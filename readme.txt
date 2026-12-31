=== Ta3lim ===
Contributors: ta3lim
Tags: lms, courses, e-learning, quiz, certificate
Requires at least: 6.5
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 0.8.10
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Free and open-source learning management system: courses, lessons, quizzes, progress, dashboards and certificates.

== Description ==

Ta3lim turns a WordPress site into a school. Everything is free, with no paid add-on.

* Courses with topics, lessons and quizzes, built with drag and drop.
* Lessons with video (YouTube, Vimeo or file), free previews, durations.
* Live lessons on Zoom, Google Meet, Jitsi or Teams, in the student calendar, with a reminder one hour before.
* Quizzes: single and multiple choice (with images), true or false, short answer, matching, ordering, open answer graded by hand. Time limit, attempts, pass mark, shuffled questions. One question per screen, and the result shown when the student opens it. Leaving a quiz hands it in.
* Assignments: text and file hand-ins with a deadline, graded by the instructor.
* Progress tracking, steps in order if you want, content drip (some days after enrolling or on a date), prerequisites between courses.
* Downloadable files under each lesson.
* Course reviews with ratings, questions and answers, announcements, wishlist.
* Student dashboard: courses, grades, calendar, announcements, notifications, certificates. Students can start a course over.
* Instructors: their own courses, students and grading, with co-instructors, a gradebook and reports. Students can apply to teach.
* E-mails for every key moment, each one can be turned off.
* Learning paths: a course category shown as a path with [ta3lim_path category="slug"], each course done, current or locked. A category can open its courses one after the other. [ta3lim_modules] shows the paths as module cards with the student's progress.
* Video lessons full screen like on a phone (a course setting): swipe up for the next lesson, a video watched to the end completes the lesson. YouTube, Vimeo and video files.
* A "full screen" page template, without the theme's header and footer.
* Quiz export and import as a file.
* Printable certificates with a public verification code, designed in a visual editor: layouts, background, logo, signature, colors and texts.
* Works with classic and block themes. Templates can be overridden in yourtheme/ta3lim/.
* English and French.

== Installation ==

1. Upload the `ta3lim` folder to `/wp-content/plugins/`, or the zip from Plugins > Add New > Upload.
2. Activate it. Two pages are created: Courses and Learning dashboard.
3. Go to Ta3lim > Courses > Add course.

== Changelog ==

= 0.8.10 =
* Student record: the photo is sent as soon as it is chosen.

= 0.8.9 =
* Student record: an instructor can add, change or remove the photo of a student. It is cropped, cleared of the data phones write in it, and kept out of the media library.

= 0.8.8 =
* The profile photos chosen in Tutor LMS show again, even when Tutor is turned off.

= 0.8.7 =
* My students: a quiz taken out of its course no longer counts in the average.
* My students: the percentage says it covers all the themes, not only the one in progress.
* Dashboard and Students screen: the last visit is the same as in the list of students.

= 0.8.6 =
* Ta3lim > Instructors: choose who each instructor follows, all the students, some groups or a few students.
* New setting (Settings > Instructors): every instructor reads all the lessons, without editing them. The quizzes stay for the students.
* My students: each student shows the theme in progress, the progress over all the themes and the number of themes validated. The list can be sorted by progress or by last visit. The record starts with where the student stands, module by module.
* My students: on a phone the students come first, the filters open under a button, and the page has a title.
* Developers: the ta3lim_student_extras filter adds what a student learns outside the courses to their progress.
* My students: the list no longer opens filtered on the servers that add a "q" to the address.
* Dashboard of WordPress: an instructor finds their students there. The numbers above the lists of courses, lessons and quizzes only count their own, and the media library shows their own files.
* The "Instructor" role is now called "Ta3lim instructor".

= 0.8.5 =
* Full screen pages on a phone: the page runs under the notch and the home bar again with a block theme, which used to add a second "viewport" tag. On its side, nothing hides behind the notch.

= 0.8.4 =
* Developers: the ta3lim_resume_course filter chooses the course the dashboard proposes to pick up.

= 0.8.3 =
* Dashboard: "Pick up where you left off" proposes the last course worked in, never an empty course.
* Curriculum: a long title stays beside its circle on a phone.
* Dashboard on a phone: the tabs are on one line that scrolls. Links and buttons are easier to press.
* The log in button of the learning space has the style of the other buttons.
* A question or an answer in the notifications names the course of the lesson.
* Points are written without a useless decimal: "5 / 10".
* Video lessons: only the information of the video loads before it plays, and the image of the lesson shows meanwhile.
* Screen readers: one main title per page, no jump between the levels of the titles, no id used twice.

= 0.8.2 =
* A lesson or a quiz in the trash no longer appears in the list of the course for the instructors. Students never saw it.

= 0.8.1 =
* Quiz on a phone: pulling the page down no longer reloads it, which handed the quiz in.
* Quiz: a matching question with long answers stays inside the screen.
* Lessons: on a phone, a wide table scrolls in its own box instead of moving the whole page.
* Dashboard: with a long name, "Log out" goes to the next line instead of off the screen.
* On a touch screen, buttons no longer keep their hover colour after a tap, and a long press no longer selects their text.

= 0.8.0 =
* A course is completed only while all its steps are done. When a step is added to it, the students who had completed it finish the new step; their work, their grades and their certificate stay. Courses completed too early are corrected by this update.
* The colours of the cards, of the notes and of the text in the accent colour are CSS variables, so that a site can have a dark version.

= 0.7.2 =
* Certificate: the signature, the date and the code no longer sit on the line of the frame.

= 0.7.1 =
* Quiz: a long score, such as 30/30, stays inside the ring.
* Quiz: the timer is centred, and stays visible under the bar when the page scrolls.
* Buttons keep the same look when the theme writes its own buttons in capitals.
* Percentages are written the same way everywhere.

= 0.7.0 =
* Quiz: while a student takes a quiz, the page shows nothing that leads elsewhere, and lessons cannot be opened, even by their address.
* Quiz: leaving ends it. The student is warned before starting and when going back. Another page, tab or app hands in the answers already given, and the attempt cannot be opened again. The server checks it.
* Quiz: the pass mark is no longer shown to students.
* Copies: every attempt has a page with all the questions and the answers of the student, to save as a PDF. Open it from the student record or from "To grade".

= 0.6.0 =
* Admin: a menu of 7 lines (Home, Courses, Students, To grade, Announcements, Results, Settings). The other screens are tabs of these, and keep their address.
* Course: its lessons and quizzes show as soon as the course is opened, and its settings are sorted in five groups.
* Home: what there is to do. Copies to grade, results to publish, questions without an answer, requests to teach.
* To grade: quizzes and assignments in one list, with a button to the next copy.
* Students: one line per person, with a search. Groups, programmes and enrollments: choose people by their name.
* Settings sorted by subject. Course categories are called modules everywhere.
* The gradebook opens on a course that has grades. The list of instructors counts the courses they share.

= 0.5.3 =
* Privacy: files handed in by students are no longer in the public media library. They sit in a closed folder, and only the student and the instructors of the course can open them. Files already handed in are moved on the first visit after the update.
* Privacy: questions and answers no longer show in the comment feeds of WordPress nor in its REST API for people outside the course.
* Privacy: deleting an account now removes its enrollments, progress, quizzes, assignments and files, certificates and notifications, and takes it out of groups and programmes. The same data is in the export and erasure tools of WordPress.
* Fix: a locked lesson, quiz or assignment could be read through the REST API by a student of the course.
* Fix: with "The attempt counts as failed", a student who came back after the time was over could still be graded.
* Students can edit and delete their questions and answers. Instructors can delete any message in their courses.
* Automatic tests, run on every change.

= 0.5.2 =
* Full screen video: a time bar to drag or tap, buttons to go back or forward 10 seconds, the time, and the left and right arrow keys.
* Full screen video: the video no longer starts silently. Where the phone refuses sound before a tap, it waits on the play button and starts with its sound.
* Curriculum: a section with a single step shows as one line, without a heading to unfold.
* New filter `ta3lim_learning_outline`: hides the list of steps beside lessons and quizzes.
* Fix: "Course completed" was drawn inside a small round badge.

= 0.5.1 =
* Student records reachable from the admin: "My students" in the toolbar (an icon on phones), "Student records" in the Ta3lim menu, a link on each name in Ta3lim > Students, a "Record" link under each student in Users, and an "Open the student records" button on the Students page.
* Fix: the student records answered "page not found" when another plugin rebuilt the addresses before Ta3lim added its own. They are now put back on their own.

= 0.5.0 =
* Student records for instructors: a list of their students (search, filters by group, module, inactive, struggling) and one record per student (summary, path theme by theme, quizzes question by question, activity).
* Groups: students followed by one or more instructors, apart from the programmes. An instructor reads only the students of their groups; an administrator reads all.
* Active time: lessons, quizzes and assignments count the time a student is really active on them (new table `ta3lim_activity`), with export and erasure through the WordPress privacy tools.
* New filters `ta3lim_students_slugs` and `ta3lim_student_tabs`, new action `ta3lim_student_tab_{tab}`.
* Quiz results can stay hidden from students: shown right away, once an instructor publishes them (one student, or all their students at once), or never. Hidden results never leave the server: no score, no status, no correction, and no grade on the dashboard. Set it per quiz, or once for all the quizzes of a course.
* Timed quizzes: the timer turns gold when a quarter of the time is left and red in the last minute, then hands the answers in by itself. The server keeps the time (5 seconds of grace) and the answers given so far, so a reload resumes with the real time left and a closed tab is still graded. A warning comes before the start. Instructors can give a student extra time, and a course can set the time limit of all its quizzes.
* New action `ta3lim_quiz_published`.
* Actions from the student record: private notes only instructors read, messages and encouragements, personal challenges (a step to do, a date), badges, unlocking a locked theme, starting a theme over, one more quiz attempt, and "review this lesson" on a question missed several times. Students find them in a new dashboard tab, "From my instructors", with a notification and an email ("coach" event).
* A log on each record says who opened it and what was done. The record can be exported as CSV, with initials instead of the full name unless asked.
* New table `ta3lim_coaching` (database version 4), with export and erasure through the WordPress privacy tools. New filters `ta3lim_badges` and `ta3lim_encouragements`.
* Dates follow the site language (month names were left in English).
* Group board for instructors (`/instructor/group/<id>/`): average progress, students active in the last days, quiz average and time per student; each theme with how many students validated it, are on it or have not started; the group's strong points; the questions several students missed, to go over together; the students to keep an eye on; the last 14 days; and every student with the group average marked on their bar.
* Compare two students (`/instructor/compare/`), measured against the average of a group they share: figures, theme by theme, strong points and what to work on. Each comparison is written in the log of both records.
* New filter key: `ta3lim_students_slugs` now also gives `group` and `compare`.

= 0.4.3 =
* New filter `ta3lim_course_args`: what the course page shows (who manages it, the progress, the next step).

= 0.4.2 =
* New filter `ta3lim_modules_soon_for_all`: when modules are kept to each student's programmes, the modules with no course yet can stay in view for everyone, as "coming soon".

= 0.4.1 =
* Video lessons now start with the sound on, as students expect. When the browser refuses sound before a first tap (Safari on iPhone, for instance), the video plays silently and that first tap brings the sound back, without pausing. Turning the sound off with its button still holds for the next lessons.

= 0.4.0 =
* Programmes: gather whole modules and single courses, add the students (one e-mail or username per line), and they are enrolled on their own, a whole module at once or course after course when the module keeps the order. A course added to a module later reaches them too, and they get one notice rather than one per course.
* New setting "Students follow only the programmes you assign them": the Enroll button gives way to a short note, and only the courses of a student's programmes open to them.
* With that setting on, each student sees only their own modules: [ta3lim_modules] leaves the others out of the page, and the addresses of a module they are not enrolled in (its path, courses, lessons and quizzes) lead back to the module page with a short note. Without any module, the page says so. Administrators and instructors see every module, those they are not enrolled in marked "Preview".
* Students > Enroll in a module: paste e-mails or usernames to enroll them in a whole module, or take them out, in a few clicks.
* A module card now shows the share of its courses completed, as the path does ("2 of 7 courses completed").
* French: no-break spaces inside the « » quotation marks, so a closing mark never ends up alone on a line.

= 0.3.2 =
* The admin menu shows the hoopoe's head, Ta3lim's emblem, in place of the graduation cap.
* Video lessons whose video sits in the text (a Video block, a [video] shortcode, a YouTube or Vimeo embed or address) now play full screen too: when the "Video URL" field is empty, the first video of the text is used and left out of the lesson notes.
* Full screen pages on a phone: the top bar no longer covers the start of the page for people who see the WordPress admin bar.

= 0.3.1 =
* The address of a course category no longer shows the theme's plain list of courses: it leads to the page holding its path, or shows the path itself, full screen (filter `ta3lim_path_archive` to keep the theme's archive).
* Courses, lessons, quizzes and assignments can open in the full screen frame, without the theme's header, footer and page title; the course title moves into the course head (filter `ta3lim_app_singles`, off by default).

= 0.3.0 =
* New question types: matching and ordering. Single and multiple choice answers can show an image.
* Live lessons: a date, a length and a meeting link. They show in the student calendar, can be added to any calendar app (.ics), and students get a notice when the session is set and one hour before.
* Certificate editor with a live preview: three layouts, portrait or landscape, background image, logo, scanned signature, colors, fonts and texts with placeholders. A course can name its own signer.
* Quizzes show one question per screen with a progress bar (can be turned off per quiz). Answers are kept in the browser if the page reloads. At the end, the student opens the result: score out of the number of questions, the questions to go over first with their explanations, then the next step.
* Learning paths: the [ta3lim_path] shortcode shows the courses of a category as a path, in the order set by each course’s “Order” field. A category can open its courses one after the other (each one once the one before is completed).
* Course page: its place in its path (“Course 1 of 7”), one progress segment per step, the next step highlighted, “Video” next to video lessons. New course setting: quizzes open once every lesson is done (filter `ta3lim_quizzes_after_lessons`).
* Reel: a course can show its video lessons full screen, one after the other with a swipe (filter `ta3lim_reel`). Sound off at first and kept on for the session once turned on, a tap pauses, the student resumes where they stopped, the end of the video completes the lesson and opens the next one, and the last one ends on a card towards the quiz. Notes and files of the lesson in a sheet. Keyboard arrows and buttons for those who do not swipe, or who prefer less motion.
* Module catalogue: [ta3lim_modules] shows course categories as cards, each with its number of courses, the student's progress and a state (start, continue with the next course named, completed, coming soon). The module in progress comes first, in a large "pick up where you left off" card with the current course and lesson; the others form a grid.
* "Ta3lim: full screen" page template: the page under a slim bar, without the theme's header and footer.
* Motion: path steps and lessons come in one after the other, bars fill up, a step just completed or just opened is shown once, the quiz result counts up around a ring, and pages cross-fade in browsers that can. Everything calms down with the "reduce motion" setting. New action `ta3lim_quiz_result_ring` to add a site's own emblem inside the result ring.
* Tutor LMS import now brings matching, image matching, image answering and ordering questions, and the images of choice answers.

= 0.2.0 =
* Assignments with file hand-ins, grading and deadlines.
* Content drip, lesson files, course reset, login wall, blocks to hide on the course page.
* Reviews with ratings, questions and answers, announcements, wishlist.
* Notifications and e-mails, with one switch per e-mail.
* Co-instructors, gradebook (best, average, first or last attempt), reports.
* Student calendar, grades, announcements and notifications tabs.
* Quiz export and import. Quiz time-up setting: grade what was answered, or drop the attempt.
* Tutor LMS import now brings assignments and hand-ins, drip, lesson files, co-instructors, reviews, Q&A, announcements and wishlists.

= 0.1.0 =
* First version.
