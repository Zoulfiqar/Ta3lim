<p align="center">
  <img src="docs/marque/banniere.svg" alt="Ta3lim, l'école en ligne libre pour WordPress" width="100%">
</p>

*Ta3lim* (تعليم) veut dire « enseignement ». C'est une extension WordPress libre et gratuite pour ouvrir une école en ligne : des cours, des leçons, des quiz, la progression de chaque élève, et un certificat au bout du chemin.

Le savoir ne devrait pas avoir de péage. Il n'y a donc pas de version « Pro », pas d'abonnement, pas de porte qui reste fermée tant qu'on n'a pas payé. Tout ce qui est écrit ici est dans l'extension, pour tout le monde.

*English: Ta3lim is a free, open-source LMS for WordPress. Courses, lessons, quizzes, progress tracking, student and instructor dashboards, printable certificates. No paid tier, ever. English and French included.*

## Le chemin d'un élève

<p align="center">
  <img src="docs/marque/parcours.svg" alt="Créer le cours, suivre les leçons, passer le quiz, recevoir le certificat" width="100%">
</p>

- **Des cours en chapitres.** On glisse et on dépose les leçons et les quiz dans le programme, et on les crée sans quitter la page.
- **Des leçons** avec une vidéo (YouTube, Vimeo ou un fichier), une durée, et un aperçu gratuit quand on le veut.
- **Des cours en direct** : une leçon peut devenir une séance sur Zoom, Google Meet, Jitsi ou Teams, à une date donnée. Elle entre dans le calendrier des élèves, qui reçoivent un rappel une heure avant, et le lien pour rejoindre s'allume quinze minutes avant le début.
- **Des quiz** : choix unique ou multiple, avec des images si on veut, vrai ou faux, réponse courte (les majuscules et les accents ne comptent pas), éléments à associer, éléments à remettre dans l'ordre, et réponse libre corrigée à la main. On peut aussi régler un temps limite, un nombre d'essais et une note de réussite, et mélanger les questions. Sur téléphone, l'élève voit une question à la fois, retrouve ses réponses s'il recharge la page, et découvre sa note quand il le décide.
- **Des devoirs** : l'élève rend un texte et des fichiers avant une date limite, le formateur note et commente, et un devoir réussi fait avancer le cours.
- **La progression** de chaque élève. On peut imposer l'ordre des étapes, ouvrir les leçons peu à peu (quelques jours après l'inscription, ou à une date), et demander qu'un cours soit terminé avant d'en ouvrir un autre.
- **Des fichiers à télécharger** sous chaque leçon.
- **La vie de la classe** : des avis notés sur chaque cours, des questions et réponses, des annonces envoyées aux élèves, une liste d'envies pour les cours qu'on garde pour plus tard.
- **Un espace élève** : ses cours, ses notes, un calendrier des leçons qui s'ouvrent et des devoirs à rendre, les annonces, les notifications et ses certificats. Il peut aussi effacer sa progression et recommencer un cours.
- **Des formateurs** qui gèrent leurs propres cours, leurs élèves et leurs corrections, seuls ou à plusieurs sur un même cours. Un carnet de notes et des rapports leur montrent où en est la classe. Un élève peut demander à enseigner, et l'administrateur accepte ou refuse.
- **Des e-mails** à chaque moment qui compte, que l'on coupe un par un dans les réglages.
- **Des parcours** : une catégorie de cours devient un chemin, que le code court `[ta3lim_path category="…"]` affiche dans n'importe quelle page. Chaque cours y est terminé, en cours ou fermé, et la catégorie peut ouvrir ses cours l'un après l'autre. L'adresse de la catégorie mène à cette page, ou montre le parcours elle-même s'il n'y en a pas. Au-dessus, `[ta3lim_modules]` range ces parcours en cartes, chacune avec la progression de l'élève, et met en grand le module en cours pour reprendre d'un geste.
- **Des programmes** pour une classe ou un groupe : on y met des modules entiers et des cours à l'unité, puis on colle la liste des élèves. Ils sont inscrits tout seuls, à tout un module d'un coup, ou cours après cours quand le module impose l'ordre. Un cours ajouté plus tard à un module les rejoint aussi. On peut aussi inscrire quelques élèves à un seul module, depuis l'écran Élèves. Une case des réglages réserve les cours aux programmes : le bouton « S'inscrire » disparaît, chaque élève ne voit plus que ses propres modules, et l'adresse d'un autre module le ramène doucement aux siens. Chacun suit le chemin qu'on lui a tracé.
- **Des leçons en vidéo comme sur un téléphone**, si on coche la case dans le cours : la vidéo prend tout l'écran, un geste vers le haut ouvre la leçon suivante, et une vidéo vue jusqu'au bout compte la leçon comme terminée. YouTube, Vimeo et les fichiers vidéo marchent, sans script venu d'ailleurs.
- **Une page plein écran** à choisir dans le modèle de la page, sans l'en-tête ni le pied du thème, pour faire du site une petite application.
- **Des quiz qui voyagent** : on les exporte en fichier et on les importe dans un autre cours ou un autre site.
- **Des certificats** à imprimer ou à enregistrer en PDF, avec un code que chacun peut vérifier. On les dessine soi-même, aperçu sous les yeux : trois mises en page, une image de fond, un logo, la signature scannée, les couleurs et les mots.
- Elle marche avec les thèmes classiques comme avec les thèmes en blocs. Chaque gabarit se remplace en le copiant dans `votre-theme/ta3lim/`.

## Installer

1. Téléchargez le zip de la dernière version (ou celui que la CI fabrique), puis passez par *Extensions > Ajouter > Téléverser*.
2. Activez-la. Deux pages se créent toutes seules : *Cours* et *Mon espace de formation*.
3. Allez dans *Ta3lim > Cours > Ajouter un cours*.

Il faut WordPress 6.5 ou plus récent, et PHP 7.4 ou plus récent.

Les mises à jour arrivent ensuite comme pour toute extension : quand une nouvelle version paraît sur GitHub, la page *Extensions* propose « Mettre à jour maintenant », et vous pouvez activer les mises à jour automatiques. Le lien « Vérifier les mises à jour », sous le nom de l'extension, demande à GitHub sans attendre.

## Venir de Tutor LMS

Si votre site tourne sous Tutor LMS, le menu *Ta3lim > Importer* apparaît. Il recopie vos cours, leurs chapitres, leçons, quiz et devoirs, leurs fichiers, leurs formateurs et l'ouverture progressive, puis vos élèves avec leur progression, leurs résultats, leurs devoirs rendus et leurs certificats, dont les codes restent valables. Les avis, les questions et réponses, les annonces et les listes d'envies suivent aussi. Tutor n'est jamais modifié : on peut relancer l'import autant de fois qu'on veut, les copies se mettent à jour sans se doubler.

Quelques morceaux ne passent pas encore : les leçons en direct, la vente des cours, et certains types de questions (associer, remettre dans l'ordre, images), qui deviennent des questions ouvertes corrigées à la main. Le compte-rendu de l'import les nomme un par un. Faites une sauvegarde avant le premier import.

## Codes courts

- `[ta3lim_courses]` affiche le catalogue. Il accepte `per_page`, `category` (le slug d'une catégorie), `orderby` (`date`, `title` ou `menu_order`) et `search="no"` pour cacher la recherche.
- `[ta3lim_dashboard]` affiche l'espace de l'élève et du formateur.
- `[ta3lim_path category="…"]` affiche le parcours d'une catégorie.
- `[ta3lim_modules]` affiche les catégories du haut en cartes de modules. `parent="…"` prend plutôt les enfants d'une catégorie, et `include="a,b,c"` choisit les modules et leur ordre. Le module en cours passe en tête, dans une grande carte « Reprendre » : `resume="no"` le laisse dans la grille.

## Pour les développeurs

Ta3lim envoie des actions à chaque étape importante : `ta3lim_enrolled`, `ta3lim_item_completed`, `ta3lim_course_completed`, `ta3lim_quiz_finished`, `ta3lim_certificate_issued`, `ta3lim_instructor_approved`, `ta3lim_quiz_reviewed`, `ta3lim_quiz_published` (les résultats d'un quiz sont publiés aux élèves) et `ta3lim_course_reset`. Il fournit aussi les filtres `ta3lim_can_enroll`, `ta3lim_dashboard_tabs`, `ta3lim_template_file`, `ta3lim_item_locked` (pour fermer une étape selon vos propres règles), `ta3lim_path_steps` (les étapes d'un parcours), `ta3lim_path_url` (la page qui montre un parcours), `ta3lim_path_archive` (garder la page de catégorie du thème au lieu du parcours), `ta3lim_app_singles` (ouvrir les cours, leçons et quiz dans le cadre plein écran, sans l'en-tête du thème), `ta3lim_quizzes_after_lessons` (ouvrir les quiz seulement après toutes les leçons), `ta3lim_reel` (les leçons en vidéo plein écran), l'action `ta3lim_quiz_result_ring` (dans l'anneau du résultat d'un quiz, au-dessus du score), `ta3lim_modules` (les cartes du catalogue de modules), `ta3lim_modules_url` (la page où revient un élève quand un module ne lui est pas ouvert), `ta3lim_modules_soon_for_all` (montrer à tous les élèves les modules encore vides, en « bientôt »), `ta3lim_course_args` (ce que montre la page d'un cours : qui le gère, la progression, l'étape suivante), `ta3lim_students_slugs` (les mots des adresses des fiches élèves, du tableau d'un groupe et de la comparaison), `ta3lim_student_tabs` et l'action `ta3lim_student_tab_{onglet}` (ajouter un onglet à la fiche d'un élève), `ta3lim_badges` (les badges qu'un formateur peut remettre, avec leur dessin), `ta3lim_encouragements` (les phrases toutes prêtes de la fiche), l'action `ta3lim_students_screen` (en bas de l'écran Élèves) et `ta3lim_assignment_mimes` (les fichiers acceptés pour les devoirs).

Pour vérifier les traductions : `node tools/i18n.js`.

Pour essayer l'extension sans installer de serveur, lancez un WordPress jetable avec [WordPress Playground](https://wordpress.org/playground/) depuis le dossier du dépôt. Il demande seulement Node.js :

```
npx @wp-playground/cli server --port=9400 --mount-dir . /wordpress/wp-content/plugins/ta3lim --blueprint=tools/playground.json
```

Ouvrez ensuite http://127.0.0.1:9400. Le compte administrateur est `admin`, avec le mot de passe `password`. Pour essayer l'import, remplacez `tools/playground.json` par `tools/playground-tutor.json` : Tutor LMS s'installe à côté, et son bouton de cours d'exemple fournit de quoi importer. Les notes sur les données de Tutor sont dans `docs/dev/import-tutor.md`.

Pour sortir une version : mettez le même numéro dans l'en-tête `Version` et `TA3LIM_VERSION` de `ta3lim.php`, et dans `Stable tag` de `readme.txt`, puis poussez le tag `v0.X.Y`. La CI vérifie les numéros, fabrique `ta3lim.zip` et ouvre un brouillon de version sur GitHub. Publier ce brouillon déclenche la mise à jour sur tous les sites.

## Licence

GPL 2.0 ou plus récente, comme WordPress. Le logo, la mascotte et les illustrations sont dans [`docs/marque`](docs/marque), avec leur petite histoire.

<p align="center">
  <img src="docs/marque/houdhoud.svg" alt="Houdhoud, la huppe de Ta3lim" width="120"><br>
  <sub>Houdhoud, la huppe qui rapportait le savoir à Salomon, veille désormais sur vos cours.</sub>
</p>
