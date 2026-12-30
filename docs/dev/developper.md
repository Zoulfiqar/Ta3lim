# Guide du développeur

## Essayer Ta3lim sur son ordinateur

Il faut seulement Node.js. Depuis le dossier du dépôt :

```
npx @wp-playground/cli server --port=9400 --mount-dir . /wordpress/wp-content/plugins/ta3lim --blueprint=tools/playground.json
```

Ouvrez ensuite http://127.0.0.1:9400. Le compte est `admin`, le mot de passe `password`. Ce WordPress est temporaire.

Pour essayer l'import depuis Tutor LMS, remplacez `tools/playground.json` par `tools/playground-tutor.json`. Les notes sur les données de Tutor sont dans [import-tutor.md](import-tutor.md).

## Changer l'apparence

Copiez un fichier du dossier `templates/` dans `votre-theme/ta3lim/`, puis modifiez la copie. Elle remplace l'original.

Le modèle de page plein écran de Ta3lim affiche une page sans l'en-tête ni le pied du thème.

Les couleurs sont des variables CSS, à changer sur `.ta3lim` : `--ta3lim-accent` (boutons), `--ta3lim-accent-text` (textes, traits et barres), `--ta3lim-surface` (cartes), `--ta3lim-line`, `--ta3lim-soft`, `--ta3lim-success`, `--ta3lim-error`, `--ta3lim-error-soft`, `--ta3lim-warn` et `--ta3lim-warn-soft`. Pour une version sombre, donnez-leur d'autres valeurs ; la barre plein écran et le fond de page suivent `--ta3lim-appbar-bg` et `--ta3lim-app-bg`.

## Options des codes courts

- `[ta3lim_courses]` : `per_page`, `category` (identifiant du module, une catégorie de cours pour WordPress), `orderby` (`date`, `title` ou `menu_order`), `search="no"` pour cacher la recherche.
- `[ta3lim_path]` : `category`.
- `[ta3lim_modules]` : `parent` pour les enfants d'un module, `include="a,b,c"` pour choisir les modules et leur ordre, `resume="no"` pour ne pas mettre en avant le module en cours.

## Actions

| Nom | Quand |
|---|---|
| `ta3lim_enrolled` | Un élève est inscrit |
| `ta3lim_item_completed` | Une étape est terminée |
| `ta3lim_course_completed` | Un cours est terminé |
| `ta3lim_course_reset` | Un élève recommence un cours |
| `ta3lim_quiz_finished` | Un quiz est rendu |
| `ta3lim_quiz_reviewed` | Un quiz est corrigé à la main |
| `ta3lim_quiz_published` | Les résultats d'un quiz sont publiés |
| `ta3lim_certificate_issued` | Un certificat est délivré |
| `ta3lim_instructor_approved` | Un formateur est accepté |
| `ta3lim_quiz_result_ring` | Affichage du résultat d'un quiz, au-dessus du score |
| `ta3lim_quiz_copy_head` | Fin de l'en-tête de la copie à imprimer, pour ses couleurs et ses polices |
| `ta3lim_students_screen` | Affichage du bas de l'écran Élèves |
| `ta3lim_student_tab_{onglet}` | Affichage d'un onglet ajouté à la fiche d'un élève |

## Filtres

| Nom | Ce qu'il change |
|---|---|
| `ta3lim_can_enroll` | Le droit de s'inscrire à un cours |
| `ta3lim_item_locked` | Une étape fermée ou ouverte |
| `ta3lim_quizzes_after_lessons` | Les quiz ouverts seulement après les leçons |
| `ta3lim_reel` | Les leçons en vidéo plein écran |
| `ta3lim_learning_outline` | La liste des étapes à côté des leçons et des quiz |
| `ta3lim_app_singles` | Les cours, leçons et quiz sans l'en-tête du thème |
| `ta3lim_course_args` | Le contenu de la page d'un cours |
| `ta3lim_dashboard_tabs` | Les onglets de l'espace élève |
| `ta3lim_template_file` | Le fichier de gabarit utilisé |
| `ta3lim_path_steps` | Les étapes d'un parcours |
| `ta3lim_path_url` | La page qui affiche un parcours |
| `ta3lim_path_archive` | Garder la page de catégorie du thème |
| `ta3lim_modules` | Les cartes de modules |
| `ta3lim_modules_url` | La page où revient un élève si un module lui est fermé |
| `ta3lim_modules_soon_for_all` | Montrer à tous les modules encore vides |
| `ta3lim_students_slugs` | Les mots des adresses des fiches élèves |
| `ta3lim_student_extras` | Ce qu'un élève apprend hors des cours, avec son avancement, sur sa fiche et dans la liste |
| `ta3lim_student_tabs` | Les onglets de la fiche d'un élève |
| `ta3lim_badges` | Les badges qu'un formateur peut donner |
| `ta3lim_encouragements` | Les messages tout prêts de la fiche |
| `ta3lim_assignment_mimes` | Les types de fichiers acceptés pour les devoirs |

## Traductions

`node tools/i18n.js` signale les traductions françaises manquantes ou inutiles.

## Sortir une version

1. Mettez le même numéro dans l'en-tête `Version` et dans `TA3LIM_VERSION` (`ta3lim.php`), et dans `Stable tag` (`readme.txt`).
2. Poussez le tag `v0.X.Y`. GitHub vérifie les numéros, fabrique `ta3lim.zip` et prépare un brouillon de version.
3. Publiez le brouillon. Les sites qui utilisent Ta3lim voient alors la mise à jour.
