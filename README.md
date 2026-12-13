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
- **Des quiz** : choix unique, choix multiple, vrai ou faux, réponse courte (les majuscules et les accents ne comptent pas), réponse libre corrigée à la main. On peut aussi régler un temps limite, un nombre d'essais et une note de réussite, et mélanger les questions.
- **La progression** de chaque élève. On peut imposer l'ordre des étapes et demander qu'un cours soit terminé avant d'en ouvrir un autre.
- **Un espace élève** : ses cours, ses notes de quiz, ses certificats.
- **Des formateurs** qui gèrent leurs propres cours, leurs élèves et leurs corrections. Un élève peut demander à enseigner, et l'administrateur accepte ou refuse.
- **Des certificats** à imprimer ou à enregistrer en PDF, avec un code que chacun peut vérifier.
- Elle marche avec les thèmes classiques comme avec les thèmes en blocs. Chaque gabarit se remplace en le copiant dans `votre-theme/ta3lim/`.

## Installer

1. Téléchargez le zip de la dernière version (ou celui que la CI fabrique), puis passez par *Extensions > Ajouter > Téléverser*.
2. Activez-la. Deux pages se créent toutes seules : *Cours* et *Mon espace de formation*.
3. Allez dans *Ta3lim > Cours > Ajouter un cours*.

Il faut WordPress 6.5 ou plus récent, et PHP 7.4 ou plus récent.

## Codes courts

- `[ta3lim_courses]` affiche le catalogue. Il accepte `per_page`, `category` (le slug d'une catégorie), `orderby` (`date`, `title` ou `menu_order`) et `search="no"` pour cacher la recherche.
- `[ta3lim_dashboard]` affiche l'espace de l'élève et du formateur.

## Pour les développeurs

Ta3lim envoie des actions à chaque étape importante : `ta3lim_enrolled`, `ta3lim_item_completed`, `ta3lim_course_completed`, `ta3lim_quiz_finished`, `ta3lim_certificate_issued` et `ta3lim_instructor_approved`. Il fournit aussi les filtres `ta3lim_can_enroll`, `ta3lim_dashboard_tabs` et `ta3lim_template_file`.

Pour vérifier les traductions : `node tools/i18n.js`.

Pour essayer l'extension sans installer de serveur, lancez un WordPress jetable avec [WordPress Playground](https://wordpress.org/playground/) depuis le dossier du dépôt. Il demande seulement Node.js :

```
npx @wp-playground/cli server --port=9400 --mount-dir . /wordpress/wp-content/plugins/ta3lim --blueprint=tools/playground.json
```

Ouvrez ensuite http://127.0.0.1:9400. Le compte administrateur est `admin`, avec le mot de passe `password`.

## Licence

GPL 2.0 ou plus récente, comme WordPress. Le logo, la mascotte et les illustrations sont dans [`docs/marque`](docs/marque), avec leur petite histoire.

<p align="center">
  <img src="docs/marque/houdhoud.svg" alt="Houdhoud, la huppe de Ta3lim" width="120"><br>
  <sub>Houdhoud, la huppe qui rapportait le savoir à Salomon, veille désormais sur vos cours.</sub>
</p>
