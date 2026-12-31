# Import depuis Tutor LMS : notes de travail

Relevé le 2026-12-13 sur Tutor LMS 4.2.4 (la version de L'Académie), dans WordPress Playground, avec les cours d'exemple que Tutor importe lui-même. On lit seulement la structure des données : aucun code de Tutor n'est repris.

Pour relancer le banc d'essai : `tools/playground-tutor.json` installe Tutor depuis wordpress.org à côté de Ta3lim. L'action AJAX `tutor_import_sample_courses` crée 3 cours d'exemple (36 contenus).

## Contenu

- Cours : type `courses`. Le chapitre est un `topics` dont le `post_parent` est le cours, et l'ordre est dans `menu_order`.
- Leçons (`lesson`), quiz (`tutor_quiz`) et devoirs (`tutor_assignments`) : leur `post_parent` est le chapitre, et l'ordre est dans `menu_order`.
  - **Ne pas se fier à `_tutor_course_id`** : dans les exemples, il pointe vers un ancien site (4190). Il faut remonter leçon → chapitre → cours.
- Métadonnées du cours :
  - `_tutor_course_level` (`beginner`, `intermediate`, `expert`, `all_levels`) ;
  - durée : `_course_duration` = `{hours, minutes}` (ou `_tutor_course_duration_hours` et `_tutor_course_duration_minutes`) ;
  - `_tutor_course_benefits` et `_tutor_course_requirements` : une ligne par point, ils vont dans les objectifs et les prérequis de Ta3lim ;
  - `_tutor_course_target_audience` et `_tutor_course_material_includes` ;
  - `_tutor_course_settings[maximum_students]` ;
  - `_tutor_course_price_type` ;
  - `_thumbnail_id` ;
  - `_video` pour la vidéo d'introduction ;
  - avec Tutor Pro : `_tutor_course_prerequisites_ids`.
- Vidéo (`_video`, un tableau) :
  - `source` vaut youtube, vimeo, external_url, html5, embedded, shortcode ou bunnynet ;
  - l'adresse est dans `source_youtube`, `source_vimeo`, `source_external_url` ou `source_html5` (l'identifiant d'un média), selon la source ;
  - la durée est dans `runtime` = `{hours, minutes, seconds}`.
- Aperçu gratuit d'une leçon : `_is_preview`. Pièces jointes : `_tutor_attachments`.
- Formateurs : métadonnée utilisateur `_tutor_instructor_status` = approved. Il y a une ligne `_tutor_instructor_course_id` par cours (co-formateurs compris).

## Quiz

- Réglages (`tutor_quiz_option`, tableau sérialisé) :
  - `passing_grade` donne la note de réussite ;
  - `time_limit` = `{time_type: minutes|hours|days|weeks|seconds, time_value}` ;
  - `limit_attempts_allowed` et `attempts_allowed` ;
  - `questions_order` (asc, rand…) ;
  - `enable_answer_reveal`.
- Questions : table `wp_tutor_quiz_questions`, avec les colonnes quiz_id, question_title, question_description, answer_explanation, question_type, question_mark, question_settings et question_order.
- Réponses : table `wp_tutor_quiz_question_answers`, avec belongs_question_id, answer_title, is_correct, image_id, answer_two_gap_match et answer_order (colonnes vérifiées sur Tutor gratuit, décembre 2026).
- Correspondance des types de questions :
  - `single_choice` → single ;
  - `multiple_choice` → multiple si `question_settings[has_multiple_correct_answer]` vaut 1, sinon single ;
  - `true_false` → true_false (la bonne réponse est la ligne « True » ou « False » qui a is_correct = 1) ;
  - `fill_in_the_blank` : le texte est dans `answer_title`, avec `{dash}` pour chaque trou, et les mots attendus dans `answer_two_gap_match`, séparés par `|`. Avec un seul trou, il devient une question short (chaque morceau est accepté). Avec plusieurs trous, il devient une question open ;
  - `short_answer` et `open_ended` : Tutor les corrige à la main et n'enregistre aucune réponse. Ils deviennent des questions open ;
  - l'image d'une réponse à choix (`image_id`) est gardée si c'est bien une image de la médiathèque ;
  - `matching` → matching : chaque ligne donne une paire, `answer_title` à gauche et `answer_two_gap_match` à droite ;
  - `image_matching` → matching : l'image (`image_id`) à gauche, `answer_title` à droite ;
  - `ordering` → ordering : les lignes dans l'ordre de `answer_order`, chacune avec son `answer_title` ;
  - `image_answering` : avec une seule ligne, il devient une question short (l'image s'ajoute au texte, `answer_title` est la réponse attendue). Avec plusieurs, il devient matching, et le compte-rendu le signale ;
  - `h5p` : pas pris en charge. Il devient une question open, et le compte-rendu le signale.
- Essais : tables `wp_tutor_quiz_attempts` (course_id, quiz_id, user_id, total_marks, earned_marks, attempt_status, result, attempt_started_at, attempt_ended_at) et `wp_tutor_quiz_attempt_answers`.

## Élèves

- Inscription : un post `tutor_enrolled`. Son `post_parent` est le cours, son `post_author` est l'élève. `post_status` vaut `completed` pour une inscription active (`pending` tant qu'une commande n'est pas payée).
- Leçon terminée : métadonnée utilisateur `_tutor_completed_lesson_id_{leçon}`, qui contient l'heure.
- Cours terminé : un commentaire avec `comment_type` = `course_completed`, `comment_agent` = `TutorLMSPlugin`, `comment_post_ID` = le cours et `user_id` = l'élève. `comment_content` contient le code du certificat (16 caractères). Ce code est à garder pour que les anciens certificats restent vérifiables.

## Devoirs, ouverture progressive, vie de la classe

Ajouté pour la 0.2. Les clés marquées « vu » ont été retrouvées le 2026-12-13 dans le code de Tutor 4.2.4 (version gratuite). Les autres viennent de Tutor Pro, qu'on n'a pas : elles suivent sa documentation publique et restent à confirmer sur un vrai site Pro.

- Devoir : type `tutor_assignments`, rangé dans un chapitre comme une leçon. Ses réglages sont dans `assignment_option` (vu) :
  - `time_duration` = `{value, time}`, où time vaut `hours`, `days` ou `weeks` (vu : Tutor l'ajoute à la date d'inscription) ;
  - `total_mark`, `pass_mark` et `upload_files_limit` (Pro).
- Devoir rendu : un commentaire de type `tutor_assignment` (vu) sur le devoir, avec `comment_approved` = `submitted` (vu). La note est dans `assignment_mark`, le mot du formateur dans `instructor_note`, et les fichiers dans `uploaded_attachments` (Pro). Les fichiers ne sont pas recopiés : leurs liens sont ajoutés au texte du rendu.
- Ouverture progressive :
  - pour le cours, `_tutor_course_settings[enable_content_drip]` et `[content_drip_type]` (Pro) : `unlock_by_date` donne une date, `specific_days` un nombre de jours, `unlock_sequentially` l'ordre imposé. `after_finishing_prerequisites` n'a pas d'équivalent ;
  - pour chaque étape, `_content_drip_settings` (vu), avec `unlock_date` ou `after_xdays_of_enroll` (Pro).
- Avis : commentaire de type `tutor_course_rating` sur le cours (vu), note dans la métadonnée `tutor_rating` (vu), `comment_approved` = `approved` ou `hold`.
- Questions et réponses : commentaires de type `tutor_q_and_a` (vu). Une réponse a pour parent la question.
- Annonces : posts `tutor_announcements` (vu) dont le `post_parent` est le cours.
- Liste d'envies : métadonnée utilisateur `_tutor_course_wishlist` (vu), une ligne par cours (`add_user_meta`).
- Photo de profil : métadonnée utilisateur `_tutor_profile_photo` (vu), l'identifiant d'un média. Elle n'est pas recopiée : `Ta3lim\Avatar` la lit et la donne à WordPress.
- Fichiers d'une leçon : `_tutor_attachments`, une liste d'identifiants de médias. Ils vont dans `_ta3lim_files`.

Chaque commentaire recopié garde `_ta3lim_tutor_id`, pour ne pas le doubler au second import.

## Où c'est dans Ta3lim

- `includes/class-importer-tutor.php` (`Ta3lim\Importer_Tutor`) lit la base directement, donc l'import marche même si Tutor est désactivé. Chaque contenu copié garde `_ta3lim_tutor_id`, ce qui rend l'import rejouable sans doublons.
- `includes/admin/class-import.php` et `assets/js/import.js` gèrent la page *Ta3lim > Réglages > Importer* : une requête par cours, avec une barre de progression.
- Le détail des réponses des anciens essais n'est pas repris : seuls le score, le statut et les dates le sont. Un quiz réussi compte comme une étape faite.

Testé le 2026-12-13 dans Playground, avec les 3 cours d'exemple et un élève qui avait tout fini : un échec puis une réussite au même quiz, et le certificat. Le second import n'a créé aucun doublon.

## Pistes

Les questions d'association et de remise en ordre, les fichiers des devoirs rendus, et la vente des cours (en lien avec WooCommerce).

Import étendu testé le 2026-12-13 dans Playground, avec un faux cours Tutor (devoir noté 40/50, ouverture après 3 jours, fichier de leçon, avis 5 étoiles, une question avec sa réponse, une annonce, une envie). Tout est arrivé, et le second import n'a rien doublé.
