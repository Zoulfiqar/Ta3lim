<?php
/**
 * Automatic tests of Ta3lim, run inside a throwaway WordPress:
 *
 *   npx @wp-playground/cli run-blueprint --blueprint=tests/blueprint.json --mount-dir . /wordpress/wp-content/plugins/ta3lim
 *
 * Never load this file on a real site: it creates and deletes accounts.
 * It stops with an error as soon as the list of failures is not empty.
 *
 * @package Ta3lim
 */

use Ta3lim\Activity;
use Ta3lim\Admin;
use Ta3lim\Assignments;
use Ta3lim\Avatar;
use Ta3lim\Discussions;
use Ta3lim\Enrollment;
use Ta3lim\Exam;
use Ta3lim\Follow;
use Ta3lim\Groups;
use Ta3lim\Notifications;
use Ta3lim\Privacy;
use Ta3lim\Private_Files;
use Ta3lim\Programs;
use Ta3lim\Progress;
use Ta3lim\Quiz;
use Ta3lim\Quiz_Copy;
use Ta3lim\Students;

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'TA3LIM_TESTS' ) ) {
	throw new Exception( 'These tests only run through tests/blueprint.json.' );
}

$failures = array();
$checks   = 0;

/**
 * Notes a check.
 *
 * @param bool   $ok   Result.
 * @param string $what What should be true.
 */
$check = static function ( $ok, $what ) use ( &$failures, &$checks ) {
	++$checks;
	if ( ! $ok ) {
		$failures[] = $what;
	}
};

require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

// Every class loads (syntax and names, on the PHP version of the run).
foreach ( array_merge( glob( TA3LIM_DIR . 'includes/class-*.php' ), glob( TA3LIM_DIR . 'includes/admin/class-*.php' ) ) as $file ) {
	require_once $file;
}

/* A small school. */

$person = static function ( $login, $role = 'subscriber' ) {
	return wp_insert_user(
		array(
			'user_login'   => $login,
			'user_pass'    => wp_generate_password(),
			'user_email'   => $login . '@example.test',
			'display_name' => 'Name of ' . $login,
			'role'         => $role,
		)
	);
};
$admin   = $person( 'boss', 'administrator' );
$teacher = $person( 'teacher', 'ta3lim_instructor' );
$student = $person( 'student' );
$other   = $person( 'classmate' );
$outside = $person( 'outsider' );

// A site from before 0.8.6 kept the short name of the role.
$roles = wp_roles();
$roles->roles['ta3lim_instructor']['name'] = 'Instructor';
\Ta3lim\Roles::install();
$stored = get_option( $roles->role_key );
$check( __( 'Ta3lim instructor', 'ta3lim' ) === $stored['ta3lim_instructor']['name'], 'the role gets its new name on a site that had the old one' );
$check( user_can( $teacher, 'edit_ta3lim_courses' ), 'renaming the role keeps its rights' );

$make = static function ( $type, $title, $author, $content = '' ) {
	return wp_insert_post(
		array(
			'post_type'    => $type,
			'post_status'  => 'publish',
			'post_title'   => $title,
			'post_author'  => $author,
			'post_content' => $content,
		)
	);
};
$course = $make( 'ta3lim_course', 'Course', $teacher );
$steps  = array(
	'first'  => $make( 'ta3lim_lesson', 'First', $teacher, 'FIRST TEXT' ),
	'second' => $make( 'ta3lim_lesson', 'Second', $teacher, 'SECOND TEXT' ),
	'work'   => $make( 'ta3lim_assignment', 'Work', $teacher, 'WORK TEXT' ),
	'quiz'   => $make( 'ta3lim_quiz', 'Quiz', $teacher, 'QUIZ TEXT' ),
);
$items = array();
foreach ( $steps as $step ) {
	update_post_meta( $step, '_ta3lim_course_id', $course );
	$items[] = array( 'id' => $step );
}
update_post_meta( $course, '_ta3lim_curriculum', wp_json_encode( array( array( 'title' => 'Topic', 'items' => $items ) ) ) );
update_post_meta( $course, '_ta3lim_sequential', '1' );
update_post_meta(
	$steps['quiz'],
	'_ta3lim_questions',
	Quiz::sanitize_questions(
		array(
			array(
				'id'      => 'q1',
				'type'    => 'true_false',
				'text'    => 'True?',
				'points'  => 1,
				'answers' => array( array( 'correct' => 1 ), array() ),
			),
		)
	)
);
update_post_meta( $steps['quiz'], '_ta3lim_pass_mark', 50 );
update_post_meta( $steps['quiz'], '_ta3lim_time_limit', '1' );
Enrollment::enroll( $student, $course );
Enrollment::enroll( $other, $course );

/**
 * Body of a REST answer, as one user.
 *
 * @param string $route Route.
 * @param int    $user  User, 0 for a visitor.
 * @return array Status and body as text.
 */
$rest = static function ( $route, $user ) {
	wp_set_current_user( $user );
	$request  = new WP_REST_Request( 'GET', strtok( $route, '?' ) );
	$query    = array();
	wp_parse_str( (string) wp_parse_url( $route, PHP_URL_QUERY ), $query );
	$request->set_query_params( $query );
	$response = rest_do_request( $request );
	$body     = (string) wp_json_encode( rest_get_server()->response_to_data( $response, false ) );
	wp_set_current_user( 0 );
	return array( $response->get_status(), $body );
};

/* Locked steps. */

$first  = '/wp/v2/ta3lim_lesson/' . $steps['first'];
$second = '/wp/v2/ta3lim_lesson/' . $steps['second'];
$check( false === strpos( $rest( $first, 0 )[1], 'FIRST TEXT' ), 'a visitor does not read a lesson' );
$check( false === strpos( $rest( $first, $outside )[1], 'FIRST TEXT' ), 'someone outside the course does not read a lesson' );
$check( false !== strpos( $rest( $first, $student )[1], 'FIRST TEXT' ), 'a student reads an open lesson' );
$check( false === strpos( $rest( $second, $student )[1], 'SECOND TEXT' ), 'a student does not read a locked lesson' );
$check( false === strpos( $rest( '/wp/v2/ta3lim_assignment/' . $steps['work'], $student )[1], 'WORK TEXT' ), 'a student does not read a locked assignment' );
$check( false === strpos( $rest( '/wp/v2/ta3lim_quiz/' . $steps['quiz'], $student )[1], 'QUIZ TEXT' ), 'a student does not read a locked quiz' );
$check( false !== strpos( $rest( $second, $teacher )[1], 'SECOND TEXT' ), 'the instructor reads everything' );
Progress::mark_complete( $student, $steps['first'] );
$check( false !== strpos( $rest( $second, $student )[1], 'SECOND TEXT' ), 'the lesson opens once the one before is done' );

/* Files of assignments. */

$upload = static function ( $name ) {
	$tmp = wp_tempnam( $name );
	file_put_contents( $tmp, base64_decode( 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==' ) );
	return array(
		'name'     => $name,
		'type'     => 'image/png',
		'tmp_name' => $tmp,
		'error'    => 0,
		'size'     => filesize( $tmp ),
	);
};
global $wpdb;
$submit = static function ( $user, $files ) use ( $wpdb, $steps, $course ) {
	$wpdb->insert(
		Assignments::table(),
		array(
			'user_id'       => $user,
			'assignment_id' => $steps['work'],
			'course_id'     => $course,
			'content'       => 'My work',
			'files'         => wp_json_encode( $files ),
			'status'        => 'submitted',
			'submitted_at'  => current_time( 'mysql', true ),
		)
	);
	return (int) $wpdb->insert_id;
};
$file = Private_Files::store( $upload( 'homework.png' ), $student );
$check( is_int( $file ) && $file > 0, 'a file is kept' );
$check( ! Private_Files::can_read( $student, $file ), 'nobody reads a file before the work is saved' );
$sub = $submit( $student, array( $file ) );
Private_Files::attach( array( $file ), $sub );
$path = get_attached_file( $file );
$check( is_file( $path ) && preg_match( '#/ta3lim-private/[0-9a-f]{32}/homework\.png$#', wp_normalize_path( $path ) ), 'the file is in a folder nobody can guess' );
$check( is_file( dirname( dirname( $path ) ) . '/.htaccess' ), 'the folder is closed on Apache' );
$check( Private_Files::can_read( $student, $file ), 'the student reads their file' );
$check( Private_Files::can_read( $teacher, $file ), 'the instructor of the course reads it' );
$check( Private_Files::can_read( $admin, $file ), 'an administrator reads it' );
$check( ! Private_Files::can_read( $other, $file ), 'a classmate does not read it' );
$check( ! Private_Files::can_read( 0, $file ), 'a visitor does not read it' );
$check( false === strpos( Assignments::files_html( array( $file ) ), 'uploads' ), 'the page does not give the real address' );
$check( false === strpos( $rest( '/wp/v2/media?per_page=100', 0 )[1], 'homework' ), 'the media list of the REST API leaves it out' );
$check( 200 !== $rest( '/wp/v2/media/' . $file, 0 )[0], 'a visitor cannot ask for it by number' );
$check( 200 !== $rest( '/wp/v2/media/' . $file, $other )[0], 'a classmate cannot either' );

// A file handed in before 0.5.3, and a picture that is not a hand-in.
$old     = media_handle_sideload( $upload( 'old-work.png' ), 0, null, array( 'post_author' => $student ) );
$picture = media_handle_sideload( $upload( 'picture.png' ), 0, null, array( 'post_author' => $teacher ) );
$old_at  = get_attached_file( $old );
$sub2    = $submit( $student, array( $old, $picture ) );
Private_Files::protect_old();
clean_post_cache( $old );
$check( ! is_file( $old_at ), 'an old file leaves the public folder' );
$check( is_file( get_attached_file( $old ) ) && Private_Files::is_private( $old ), 'and is kept in the closed one' );
$check( Private_Files::can_read( $student, $old ), 'its student still reads it' );
$check( false === strpos( $rest( '/wp/v2/media?per_page=100', 0 )[1], 'old-work' ), 'the REST API no longer lists it' );
$check( is_file( get_attached_file( $picture ) ) && ! Private_Files::is_private( $picture ), 'the file of someone else is left alone' );

$check( array( 0, 9 ) === Private_Files::range( 'bytes=0-9', 100 ), 'range: the start' );
$check( array( 90, 99 ) === Private_Files::range( 'bytes=-10', 100 ), 'range: the end' );
$check( array( 50, 99 ) === Private_Files::range( 'bytes=50-500', 100 ), 'range: past the end' );
$check( null === Private_Files::range( 'bytes=200-300', 100 ), 'range: outside' );

/* Questions. */

$say = static function ( $user, $text, $parent = 0 ) use ( $course ) {
	$id = wp_insert_comment(
		array(
			'comment_post_ID'      => $course,
			'comment_parent'       => $parent,
			'comment_type'         => Discussions::TYPE,
			'comment_content'      => $text,
			'user_id'              => $user,
			'comment_author'       => get_userdata( $user )->display_name,
			'comment_author_email' => get_userdata( $user )->user_email,
			'comment_approved'     => 1,
		)
	);
	update_comment_meta( $id, 'ta3lim_course', $course );
	return (int) $id;
};
$question = $say( $student, 'PRIVATE QUESTION' );
$check( 200 !== $rest( '/wp/v2/comments/' . $question, 0 )[0], 'a visitor cannot read a question' );
$check( 200 !== $rest( '/wp/v2/comments/' . $question, $outside )[0], 'someone outside the course cannot either' );
$check( 200 === $rest( '/wp/v2/comments/' . $question, $other )[0], 'a classmate can' );
$feed = new WP_Query( array( 'feed' => 'comments-rss2', 'withcomments' => 1 ) );
$check( ! in_array( $question, array_map( 'intval', wp_list_pluck( (array) $feed->comments, 'comment_ID' ) ), true ), 'the comment feed leaves questions out' );
$plain = wp_insert_comment( array( 'comment_post_ID' => 1, 'comment_content' => 'Plain', 'comment_approved' => 1 ) );
$feed  = new WP_Query( array( 'feed' => 'comments-rss2', 'withcomments' => 1 ) );
$check( in_array( (int) $plain, array_map( 'intval', wp_list_pluck( (array) $feed->comments, 'comment_ID' ) ), true ), 'ordinary comments stay in the feed' );

$check( Discussions::can_edit( $student, get_comment( $question ) ), 'the author edits their question' );
$check( ! Discussions::can_edit( $other, get_comment( $question ) ), 'a classmate does not' );
$check( ! Discussions::can_edit( $teacher, get_comment( $question ) ), 'an instructor does not rewrite it' );
$check( Discussions::can_delete( $teacher, get_comment( $question ) ), 'but can delete it' );
$check( ! Discussions::can_delete( $other, get_comment( $question ) ), 'a classmate cannot' );
$check( ! Discussions::can_delete( $student, get_comment( $plain ) ), 'an ordinary comment is not ours to delete' );
Discussions::remove( get_comment( $question ) );
$check( ! get_comment( $question ), 'a question without answer goes for good' );

$question = $say( $student, 'ANSWERED QUESTION' );
$answer   = $say( $teacher, 'The answer', $question );
Discussions::remove( get_comment( $question ) );
$left = get_comment( $question );
$check( $left && '' === $left->comment_content && ! (int) $left->user_id && '' === $left->comment_author_email, 'an answered question loses its text and its author' );
$check( (bool) get_comment( $answer ), 'its answer stays' );
Discussions::remove( get_comment( $answer ) );
$check( ! get_comment( $question ), 'the last answer takes the empty question along' );

$question = $say( $student, 'Another' );
$answer   = $say( $teacher, 'The answer', $question );
Discussions::remove( get_comment( $question ), true );
$check( ! get_comment( $question ) && ! get_comment( $answer ), 'an instructor removes the whole conversation' );

/* Quiz: time over. */

$settings = get_option( 'ta3lim_settings', array() );
$late     = static function ( $mode, $user ) use ( $wpdb, $settings, $steps ) {
	update_option( 'ta3lim_settings', array_merge( $settings, array( 'quiz_time_up' => $mode ) ) );
	$attempt = Quiz::get_attempt( Quiz::start( $user, $steps['quiz'] ) );
	Exam::open( $attempt );
	$attempt = Quiz::get_attempt( $attempt->id );
	Quiz::save_draft( $attempt, array( 'q1' => 0 ) );
	$wpdb->update( Quiz::table(), array( 'started_at' => gmdate( 'Y-m-d H:i:s', time() - HOUR_IN_SECONDS ) ), array( 'id' => $attempt->id ) );
	Quiz::in_progress( $user, $steps['quiz'] );
	return Quiz::get_attempt( $attempt->id )->status;
};
$check( 'failed' === $late( 'abandon', $student ), 'time over, attempt dropped: coming back later does not save it' );
$check( 'passed' === $late( 'submit', $student ), 'time over, answers graded: those already saved count' );
update_option( 'ta3lim_settings', $settings );

/* Quiz: leaving it ends it. */

$begin = static function () use ( $student, $steps ) {
	return Quiz::get_attempt( Quiz::start( $student, $steps['quiz'] ) );
};
$new   = $begin();
$check( ! Exam::running( $student ) && $begin()->id === $new->id, 'an attempt never opened is not lost' );
$check( Exam::open( $new ) && ! Exam::open( $new ), 'the questions open only once' );
$check( $begin()->id === $new->id, 'pressing the start button twice does not lose the attempt' );
$check( false === strpos( $rest( $first, $student )[1], 'FIRST TEXT' ), 'no lesson can be read during a quiz' );
$check( false !== strpos( $rest( $first, $other )[1], 'FIRST TEXT' ), 'the others still read it' );
Quiz::save_draft( Quiz::get_attempt( $new->id ), array( 'q1' => 0 ) );
$check( ! Quiz_Copy::can_see( $teacher, Quiz::get_attempt( $new->id ) ), 'no copy to read before the end' );
$next = $begin();
$old  = Quiz::get_attempt( $new->id );
$check( $next->id !== $new->id && 'passed' === $old->status && 'left' === $old->end_reason, 'a quiz left is handed in with the answers saved, never resumed' );
$check( false !== strpos( $rest( $first, $student )[1], 'FIRST TEXT' ), 'the lessons are back after the quiz' );
Quiz::submit( $old, array( 'q1' => 1 ) );
$check( 'passed' === Quiz::get_attempt( $new->id )->status && ! Quiz::save_draft( $old, array( 'q1' => 1 ) ), 'a quiz handed in does not change any more' );
$check( Quiz_Copy::can_see( $teacher, $old ) && Quiz_Copy::can_see( $admin, $old ), 'the instructor reads the copy' );
$check( ! Quiz_Copy::can_see( $student, $old ) && ! Quiz_Copy::can_see( $other, $old ) && ! Quiz_Copy::can_see( 0, $old ), 'students do not' );
$copy = ta3lim_template( 'quiz-copy', Quiz_Copy::data( $old ) );
$check( false !== strpos( $copy, 'Name of student' ) && false !== strpos( $copy, 'True?' ) && false !== strpos( $copy, 'is-picked' ), 'the copy shows the student, the question and the answer' );

/* Personal data. */

$group   = $make( 'ta3lim_group', 'Group', $admin );
$program = $make( 'ta3lim_program', 'Programme', $admin );
update_post_meta( $group, Groups::STUDENTS, array( $student, $other ) );
update_post_meta( $group, Groups::TRAINERS, array( $teacher ) );
update_post_meta( $program, Programs::STUDENTS, array( $student, $other ) );
Notifications::send( $teacher, 'assignment_submitted', 'Name of student handed in', admin_url( 'admin.php?page=ta3lim-assignments&submission=' . $sub ) );
$question = $say( $student, 'LAST QUESTION' );
$theirs   = $say( $other, 'Of a classmate' );
$reply    = $say( $student, 'Reply of the student', $theirs );

Follow::save( $teacher, false, array( $group ), array( $student ) );

$export = Privacy::export( 'student@example.test' );
$text   = (string) wp_json_encode( $export['data'] );
foreach ( array( 'homework.png', 'My work', 'True?' ) as $word ) {
	$check( false !== strpos( $text, $word ), 'the export holds: ' . $word );
}
$check( array() === Privacy::export( 'nobody@example.test' )['data'], 'an unknown address exports nothing' );

$tables = array( 'enrollments', 'progress', 'quiz_attempts', 'certificates', 'submissions', 'notifications', 'activity' );
$count  = static function ( $user ) use ( $wpdb, $tables ) {
	$n = 0;
	foreach ( $tables as $table ) {
		$n += (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}ta3lim_{$table} WHERE user_id = %d", $user ) );
	}
	return $n;
};

/* The admin. */

wp_set_current_user( $teacher );
$kinds = wp_list_pluck( Admin\Grading::waiting(), 'kind' );
$check( in_array( 'assignment', $kinds, true ), 'an assignment handed in waits in "To grade"' );
wp_set_current_user( $outside );
$check( array() === Admin\Grading::waiting(), 'nothing to grade for someone who teaches nothing' );
wp_set_current_user( 0 );

$check( 1 === Enrollment::count_people( array( $course ), 'classmate' ), 'the list of students finds a person by name' );
Enrollment::enroll( $other, $make( 'ta3lim_course', 'Another course', $admin ) );
$people = Enrollment::people( array() );
$check( count( $people ) === count( array_unique( $people ) ) && in_array( $other, $people, true ), 'someone with two courses is listed once' );

$found = static function ( $text, $viewer ) {
	return wp_list_pluck( Admin\People::find( $text, $viewer ), 'login' );
};
$check( in_array( 'outsider', $found( 'outsi', $admin ), true ), 'an administrator finds any account by its name' );
$check( ! in_array( 'outsider', $found( 'outsi', $teacher ), true ), 'an instructor does not search the accounts they do not follow' );
$check( in_array( 'classmate', $found( 'classm', $teacher ), true ), 'but finds their own students' );
$check( '' === Admin\People::find( 'classm', $teacher )[0]['email'], 'without their e-mail' );
$read = Admin\People::read( "classmate\nclassmate@example.test, nobody-here" );
$check( array( $other ) === $read['ids'] && array( 'nobody-here' ) === $read['unknown'], 'names and e-mails are read, each person once' );

/* Instructors who share the lessons and the students. */

$settings  = get_option( 'ta3lim_settings', array() );
$colleague = $person( 'colleague', 'ta3lim_instructor' );
$taught    = array( $steps['first'], $steps['quiz'] );
$readers   = static function () use ( $colleague, $taught ) {
	return array_map(
		static function ( $id ) use ( $colleague ) {
			return ta3lim_can_read_item( $id, $colleague );
		},
		$taught
	);
};
$check( array( false, false ) === $readers(), 'alone, an instructor does not read the lessons of a colleague' );
$check( array() === Students::visible_ids( $colleague ) && array() === Groups::of_trainer( $colleague ), 'nor follows the students of a colleague' );
update_option( 'ta3lim_settings', array_merge( $settings, array( 'instructors_read' => 1 ) ) );
$check( array( true, false ) === $readers(), 'with the setting, they read every lesson, but not the quizzes' );
$check( ! ta3lim_can_manage_course( $course, $colleague ), 'and still do not edit the course' );
$check( ! Activity::measured( $colleague, $steps['first'] ), 'their time on a lesson is not counted' );
$check( ! ta3lim_can_read_item( $steps['first'], $outside ), 'it opens nothing to the others' );
$check( array() === Students::visible_ids( $colleague ), 'reading the lessons gives no student' );
Follow::save( $colleague, false, array(), array( $other ) );
$check( array( $other ) === Students::visible_ids( $colleague ), 'an instructor may follow one student' );
Follow::save( $colleague, false, array( $group ), array() );
$check( in_array( $colleague, Groups::trainers( $group ), true ) && in_array( $teacher, Groups::trainers( $group ), true ), 'choosing a group keeps its other instructors' );
Follow::save( $colleague, true, array(), array() );
$check( ! in_array( $colleague, Groups::trainers( $group ), true ), 'and leaving it takes only this one out' );
$check( Students::can_view( $colleague, $student ) && Groups::of_trainer( $colleague ), 'or every student and every group' );
$check( ! Students::can_view( $colleague, $teacher ) && ! Students::can_view( $colleague, $admin ), 'but not their colleagues' );

$seen = get_user_meta( $student, 'ta3lim_last_login', true );
update_user_meta( $student, 'ta3lim_last_login', '2099-01-01 10:00:00' );
$check( '2099-01-01 10:00:00' === Students::last_visit( $student, '2026-01-01 10:00:00' ) && '2099-01-02 10:00:00' === Students::last_visit( $student, '2099-01-02 10:00:00' ), 'the last visit is the most recent of the activity and the login' );
$seen ? update_user_meta( $student, 'ta3lim_last_login', $seen ) : delete_user_meta( $student, 'ta3lim_last_login' );

$old_quiz = wp_insert_post( array( 'post_type' => 'ta3lim_quiz', 'post_status' => 'publish', 'post_title' => 'Old quiz' ) );
$before   = Students::quiz_average( $student );
$wpdb->insert( Quiz::table(), array( 'user_id' => $student, 'quiz_id' => $old_quiz, 'status' => 'failed', 'score' => 1, 'max_score' => 100, 'started_at' => '2026-01-01 10:00:00', 'finished_at' => '2026-01-01 10:01:00', 'questions' => '[]', 'answers' => '[]', 'results' => '[]' ) );
$check( in_array( $old_quiz, Students::quiz_ids( $student ), true ) && $before === Students::quiz_average( $student ), 'a quiz out of its course does not count in the average' );
$wpdb->delete( Quiz::table(), array( 'quiz_id' => $old_quiz ) );
wp_delete_post( $old_quiz, true );

$extras   = static function () {
	return array(
		array(
			'title'   => 'Reading',
			'text'    => '2 of 4',
			'percent' => 50,
			'tab'     => 'summary',
		),
	);
};
$newcomer = wp_insert_user(
	array(
		'user_login' => 'newcomer',
		'user_pass'  => wp_generate_password(),
		'user_email' => 'newcomer@example.test',
	)
);
add_filter( 'ta3lim_student_extras', $extras );
$overview = Students::overview( $newcomer );
$check( 50 === $overview['progress'] && 'Reading: 2 of 4' === Students::now( $overview, 0 ), 'a student without a course shows what they learn elsewhere' );
remove_filter( 'ta3lim_student_extras', $extras );
require_once ABSPATH . 'wp-admin/includes/user.php';
wp_delete_user( $newcomer );
wp_set_current_user( $colleague );
$check( array( 'author' => $colleague ) === Admin\Admin::own_media( array() ), 'the media library shows an instructor their own files' );
$check( Admin\Admin::follows_only(), 'without a course, they only have the screens about the students' );
wp_set_current_user( $teacher );
$check( ! Admin\Admin::follows_only(), 'someone who teaches keeps every screen' );
wp_set_current_user( 0 );
$_GET = array( 'q' => '/instructor/' );
$list = Students::listing( $colleague );
$check( $list['total'] === count( $list['rows'] ) && $list['total'] > 0, 'a "q" put in the address by the server does not filter the list' );
$_GET = array( 'search' => 'classm' );
$check( array( $other ) === wp_list_pluck( Students::listing( $colleague )['rows'], 'id' ), 'the search finds a student' );
$_GET = array();
foreach ( $list['rows'] as $row ) {
	$check( $row['progress'] === Students::figures( $row['id'] )['progress'], 'the list and the record give the same progress: ' . $row['user']->user_login );
}
update_option( 'ta3lim_settings', $settings );

foreach ( Admin\Menu::lines() as $slug => $line ) {
	foreach ( array_keys( $line['tabs'] ) as $tab ) {
		$check( $slug === Admin\Menu::line_of( $tab ), 'the tab belongs to one line of the menu: ' . $tab );
	}
}
$check( "0\xC2\xA0%" === ta3lim_percent( 0 ) && "67\xC2\xA0%" === ta3lim_percent( 66.7 ), 'a percentage is rounded and written with a space' );
$sheet = (string) file_get_contents( TA3LIM_DIR . 'templates/certificate.php' ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- a local file.
$check( preg_match( '/\.frame \{ position: absolute; inset: (\d+)mm/', $sheet, $line ) && preg_match( '/\.has-frame \.foot \{ bottom: (\d+)mm/', $sheet, $foot ) && $foot[1] >= $line[1] + 4, 'the foot of the certificate stays above the line of its frame' );
$check( 7 === count( Admin\Menu::lines() ), 'the menu has 7 lines' );
$check( '' === Admin\Menu::line_of( 'edit.php?post_type=page' ), 'the menu leaves the other screens alone' );
$empty = $make( 'ta3lim_course', 'A course without a quiz', $teacher );
$check( $course === Admin\Learning::first_graded( array( get_post( $empty ), get_post( $course ) ) ), 'the gradebook opens on a course with grades' );

/* A step added to a completed course. */

$short = $make( 'ta3lim_course', 'A short course', $teacher );
$steps['alone'] = $make( 'ta3lim_lesson', 'Alone', $teacher );
$steps['later'] = $make( 'ta3lim_quiz', 'Later', $teacher );
$list  = static function ( $keys ) use ( $short, $steps ) {
	$items = array();
	foreach ( $keys as $key ) {
		update_post_meta( $steps[ $key ], '_ta3lim_course_id', $short );
		$items[] = array( 'id' => $steps[ $key ] );
	}
	update_post_meta( $short, '_ta3lim_curriculum', wp_json_encode( array( array( 'title' => 'Topic', 'items' => $items ) ) ) );
};
$state = static function () use ( $other, $short ) {
	return Enrollment::get( $other, $short )->status;
};
$list( array( 'alone' ) );
Enrollment::enroll( $other, $short );
Progress::mark_complete( $other, $steps['alone'] );
$paper = \Ta3lim\Certificate::get_for( $other, $short );
$check( 'completed' === $state() && $paper, 'every step done: the course is completed, with its certificate' );
$list( array( 'alone', 'later' ) );
$check( 'active' === $state() && 50 === Progress::percent( $other, $short ), 'a quiz added afterwards opens the course again, and the lessons stay done' );
$check( $paper->code === \Ta3lim\Certificate::get_for( $other, $short )->code, 'the certificate already given stays' );
wp_update_post( array( 'ID' => $steps['later'], 'post_status' => 'draft' ) );
$check( 'completed' === $state(), 'the quiz taken offline: the course is completed again' );
wp_update_post( array( 'ID' => $steps['later'], 'post_status' => 'publish' ) );
$check( 'active' === $state(), 'and published again: it is to be finished' );
$check( in_array( $steps['later'], ta3lim_course_items( $short, false ), true ), 'the instructors see it in the list of the course' );
wp_trash_post( $steps['later'] );
$check( array( $steps['alone'] ) === ta3lim_course_items( $short, false ), 'in the trash: it leaves the list, for the instructors too' );
wp_untrash_post( $steps['later'] );
wp_update_post( array( 'ID' => $steps['later'], 'post_status' => 'publish' ) );
$check( 2 === count( ta3lim_course_items( $short ) ) && 'active' === $state(), 'restored and published: it is back in its place' );
$wpdb->update( Enrollment::table(), array( 'status' => 'completed' ), array( 'user_id' => $other, 'course_id' => $short ) );
Progress::sync_all();
$check( 'active' === $state(), 'the update of the plugin corrects the courses completed too early' );
Progress::mark_complete( $other, $steps['later'] );
$check( 'completed' === $state() && $paper->code === \Ta3lim\Certificate::get_for( $other, $short )->code, 'the quiz passed: completed, with the same certificate' );

/* 0.8.3: small faults found by going through every page. */

$check( 0 === Progress::resume_course( $other, array( 0 ) ), 'an empty course is never proposed to pick up' );
$check( false === strpos( ta3lim_form_fields( 'ta3lim_test' ), ' id=' ) && false !== strpos( ta3lim_form_fields( 'ta3lim_test' ), wp_create_nonce( 'ta3lim_test' ) ), 'the hidden fields of a form carry no id, so that a page can hold several forms' );
$check( '<h2 class="a">A</h2><h3>B</h3><hr>' === ta3lim_lower_headings( '<h1 class="a">A</h1><h2>B</h2><hr>' ) && '<h2>B</h2>' === ta3lim_lower_headings( '<h2>B</h2>' ), 'the headings of a lesson leave the first level to its title' );
$check( '10' === ta3lim_number( 10.0 ) && 1 === preg_match( '/^7[.,]5$/', ta3lim_number( 7.5 ) ), 'points have a decimal only when they need one' );
$check( get_the_title( $steps['alone'] ) . ' (' . get_the_title( $short ) . ')' === ta3lim_full_title( $steps['alone'] ) && get_the_title( $short ) === ta3lim_full_title( $short ), 'a notice about a question names the course of the lesson' );

/* 0.8.4: a plugin can choose the course to pick up. */

$pick = static function () use ( $short ) {
	return $short;
};
add_filter( 'ta3lim_resume_course', $pick );
$check( 0 === Progress::resume_course( $other, array( 0 ) ), 'the filter never proposes a course that is not in progress' );
$check( $short === Progress::resume_course( $other, array( $short ) ), 'the course chosen by the filter is proposed' );
remove_filter( 'ta3lim_resume_course', $pick );

/* 0.8.5: one viewport tag on the full screen pages, ours. */

add_action( 'wp_head', '_block_template_viewport_meta_tag', 0 );
\Ta3lim\App_Page::own_viewport( '/theme/page.php' );
$check( 0 === has_action( 'wp_head', '_block_template_viewport_meta_tag' ), 'the other pages keep the viewport tag of WordPress' );
\Ta3lim\App_Page::own_viewport( TA3LIM_DIR . 'templates/single-app.php' );
$check( false === has_action( 'wp_head', '_block_template_viewport_meta_tag' ), 'the full screen pages keep only their own' );

/* 0.8.8: the profile photo chosen in Tutor. */

$check( false !== strpos( get_avatar_url( $teacher ), 'gravatar.com' ), 'without a photo on the site, WordPress keeps its own' );
update_user_meta( $teacher, '_tutor_profile_photo', $picture );
$check( wp_get_attachment_image_url( $picture, 'thumbnail' ) === get_avatar_url( $teacher ), 'the photo chosen in Tutor shows again' );
$check( false === strpos( get_avatar_url( $teacher, array( 'force_default' => true ) ), 'picture' ), 'the settings page still shows the default image' );
update_user_meta( $teacher, '_tutor_profile_photo', 999999 );
$check( false !== strpos( get_avatar_url( $teacher ), 'gravatar.com' ), 'a photo since deleted leaves no broken image' );

/* 0.8.9: the photo an instructor adds. */

$before_photo = (int) wp_count_posts( 'attachment' )->inherit;
$check( Avatar::save( $student, get_attached_file( $picture ) ), 'an instructor adds a photo' );
$photo = wp_upload_dir()['basedir'] . '/ta3lim-photos/' . Avatar::own( $student );
$check( is_file( $photo ) && false !== strpos( get_avatar_url( $student ), Avatar::own( $student ) ), 'and it shows' );
$check( false !== strpos( file_get_contents( TA3LIM_DIR . 'assets/js/record.js' ), 'data-ta3lim-send' ), 'the script of the record sends it' );
$check( (int) wp_count_posts( 'attachment' )->inherit === $before_photo, 'it stays out of the media library' );
$check( ! Avatar::save( $student, __FILE__ ) && is_file( $photo ), 'a file that is not an image changes nothing' );

Progress::mark_complete( $other, $steps['first'] );
$before = $count( $other );
$path   = get_attached_file( $file );
$check( $count( $student ) > 0, 'the student has data to delete' );
require_once ABSPATH . 'wp-admin/includes/user.php';
wp_delete_user( $student, $admin );
$check( 0 === $count( $student ), 'a deleted account leaves no row' );
$check( $before === $count( $other ), 'the data of the others does not move' );
$check( ! is_file( $path ) && ! get_post( $file ), 'its files are deleted' );
$check( ! is_file( $photo ), 'its photo too' );
$check( ! get_comment( $question ), 'its question is deleted' );
$check( get_comment( $reply ) && ! (int) get_comment( $reply )->user_id && false === strpos( get_comment( $reply )->comment_author, 'student' ), 'its answer to someone else has no name left' );
$check( array( $other ) === array_map( 'intval', get_post_meta( $group, Groups::STUDENTS, true ) ), 'it leaves its group' );
$check( array() === Follow::students( $teacher ), 'and the instructors who followed it' );
$check( array( $other ) === array_map( 'intval', get_post_meta( $program, Programs::STUDENTS, true ) ), 'it leaves its programme' );
$check( 0 === (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . Notifications::table() . ' WHERE url LIKE %s', '%&submission=' . $sub ) ), 'the notices about its work are deleted' );
$check( is_file( get_attached_file( $picture ) ), 'a picture of the media library is never deleted' );

$check( true === Privacy::erase( 'classmate@example.test' )['items_removed'] && 0 === $count( $other ), 'the erasure tool empties the data of a person' );
$check( (bool) get_userdata( $other ), 'and keeps the account' );
wp_delete_user( $teacher, $admin );
$check( array() === get_post_meta( $group, Groups::TRAINERS, true ), 'a deleted instructor leaves the group' );

/* Result. */

$report = sprintf( 'Ta3lim tests, PHP %s, WordPress %s: %d checks, %d failed.', PHP_VERSION, get_bloginfo( 'version' ), $checks, count( $failures ) );
echo esc_html( $report ) . "\n";
if ( $failures ) {
	throw new Exception( $report . "\n- " . implode( "\n- ", $failures ) . "\n" );
}
