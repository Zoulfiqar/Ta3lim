<p align="center">
  <img src="docs/marque/banniere.svg" alt="Ta3lim, l'école en ligne libre pour WordPress" width="100%">
</p>

Ta3lim est une extension WordPress pour donner des cours en ligne. Vous créez les cours, vos élèves les suivent sur leur téléphone ou leur ordinateur, et vous voyez où chacun en est.

Elle est gratuite, en entier. Il n'y a pas de version payante.

Le nom vient de l'arabe *ta'lim* (تعليم), qui veut dire « enseignement ».

<p align="center">
  <img src="docs/marque/parcours.svg" alt="Créer le cours, suivre les leçons, passer le quiz, recevoir le certificat" width="100%">
</p>

## Ce que voit l'élève

- Ses cours, avec ce qu'il a fini et ce qu'il lui reste à faire.
- Des leçons en texte ou en vidéo. Les vidéos peuvent s'afficher en plein écran, et on passe à la suivante en glissant le doigt.
- Des quiz et des devoirs, avec ses notes.
- Un calendrier, les annonces et les messages de ses formateurs.
- Un certificat à la fin du cours, à imprimer ou à enregistrer en PDF.

## Ce que fait le formateur

- Il construit ses cours en glissant les leçons et les quiz dans l'ordre qu'il veut.
- Il choisit si tout est ouvert dès le début ou si les leçons s'ouvrent petit à petit.
- Il corrige les devoirs et les réponses écrites. Les autres questions se corrigent toutes seules.
- Il peut donner un cours en direct sur Zoom, Google Meet, Jitsi ou Teams.
- Il ouvre la fiche d'un élève de son groupe pour voir son temps de travail, ses notes et ses difficultés. Il peut lui écrire ou lui accorder un nouvel essai.

## Ce que règle l'administrateur

- Les groupes d'élèves et leurs formateurs.
- Les cours ouverts à chaque classe.
- La couleur du site, les e-mails envoyés et le dessin du certificat.

Ta3lim ne sait pas vendre des cours : il n'y a pas de paiement.

## Installer

Il faut WordPress 6.5 et PHP 7.4, ou plus récent.

1. Téléchargez `ta3lim.zip` sur la page de la [dernière version](https://github.com/Zoulfiqar/Ta3lim/releases/latest).
2. Dans WordPress, allez dans *Extensions > Ajouter > Téléverser*, choisissez le fichier, puis activez l'extension.
3. Créez votre premier cours dans *Ta3lim > Cours*.

Les pages *Cours* et *Mon espace de formation* se créent toutes seules. Quand une nouvelle version sort, WordPress vous propose la mise à jour, comme pour les autres extensions.

## Vous utilisez déjà Tutor LMS ?

Le menu *Ta3lim > Importer* copie vos cours, vos élèves, leur progression et leurs certificats. Tutor LMS n'est pas modifié. Faites quand même une sauvegarde avant de commencer.

Les leçons en direct et les ventes ne sont pas copiées. Certaines questions de quiz deviennent des questions à corriger à la main. La liste s'affiche à la fin de l'import.

## Afficher les cours dans une page

Copiez un de ces codes dans la page de votre choix :

| Code | Ce qu'il affiche |
|---|---|
| `[ta3lim_courses]` | La liste des cours |
| `[ta3lim_dashboard]` | L'espace de l'élève ou du formateur |
| `[ta3lim_modules]` | Les catégories de cours, en cartes |
| `[ta3lim_path category="fiqh"]` | Les cours d'une catégorie, dans l'ordre (remplacez `fiqh` par l'identifiant de la vôtre) |

## Un problème, une idée ?

Écrivez-le dans les [tickets](https://github.com/Zoulfiqar/Ta3lim/issues). Dites ce que vous avez fait, ce qui s'est passé, et joignez une capture d'écran si possible.

Pour modifier le code ou adapter Ta3lim à votre site, lisez le [guide du développeur](docs/dev/developper.md).

## Licence

Ta3lim est un logiciel libre, sous licence GPL 2.0 ou plus récente, comme WordPress.
