# Bibliothèque CP — Guide d’utilisation

Le site permet aux élèves d’enregistrer eux-mêmes les emprunts et les retours de livres. La maîtresse peut suivre les prêts de la classe, repérer les retards et gérer les fiches des élèves et des livres.

Avec WampServer et le projet installé dans le dossier `biblio`, ouvrez [l’accueil des élèves](http://localhost/biblio/) ou [l’espace de la maîtresse](http://localhost/biblio/maitresse/). Pour installer le site, consultez le [guide d’installation](LISEZMOI.md).

## Espace élèves

Les élèves se reconnaissent sur leur photo et choisissent les livres grâce aux couvertures. Aucun mot de passe n’est demandé dans cet espace.

### Emprunter un livre

1. Sur l’accueil, choisir **Emprunter un livre**.
2. Sélectionner sa photo et vérifier son prénom.
3. Sélectionner la couverture du livre à emporter. **Ce clic enregistre le prêt.**
4. Vérifier le titre et la date de retour prévue sur l’écran de confirmation.

Un élève peut avoir **3 livres à la fois**. Quand il atteint cette limite, sa fiche disparaît de la liste des élèves pouvant emprunter. Elle réapparaît dès qu’il rend un livre.

Le site propose uniquement les exemplaires disponibles. Dès qu’un exemplaire est emprunté, il disparaît de la sélection jusqu’à son retour.

### Rendre un livre

1. Sur l’accueil, choisir **Rendre un livre**.
2. Sélectionner sa photo. Seuls les élèves ayant encore un livre à rendre apparaissent.
3. Choisir la couverture du livre rendu parmi ses emprunts.
4. Attendre la confirmation. Le site enregistre la date du retour et l’exemplaire redevient disponible.

La flèche de navigation permet de revenir à l’étape précédente avant de choisir le livre. Après confirmation, le site revient automatiquement à l’accueil au bout de 10 secondes si JavaScript est activé.

## Espace de la maîtresse

Depuis l’accueil, cliquer sur **Partie maîtresse**, saisir son identifiant et son mot de passe, puis cliquer sur **Se connecter**. L’icône en forme d’œil permet de vérifier le mot de passe saisi. Sur un ordinateur partagé, cliquer sur **Déconnexion** avant de laisser la place aux élèves.

### Suivre les prêts sur le tableau de bord

Les quatre compteurs indiquent le nombre d’élèves, le nombre total de livres, le nombre d’emprunts non rendus et le nombre de retards. **Les retards sont inclus dans le total des emprunts en cours.** Par exemple, si 12 livres sont encore empruntés et que 2 sont en retard, il reste 12 livres à récupérer.

Le tableau affiche jusqu’à **5 prêts**, en commençant par les échéances les plus proches ou déjà dépassées. Saisir un nom ou un titre pour rechercher un prêt, ou choisir **En retard** pour préparer les rappels.

Le lien **Voir tous les emprunts** ouvre la liste complète, y compris les livres rendus. On peut rechercher un élève ou un livre, filtrer par mois d’emprunt et par statut, trier les colonnes et choisir le nombre de lignes par page.

### Comprendre les dates et les statuts

La date de retour prévue est fixée à **15 jours après l’emprunt**. Un livre emprunté le 3 mars est attendu le 18 mars. Il passe en retard le 19 mars s’il n’a pas été rendu.

| Statut | Signification |
| --- | --- |
| Disponible | L’exemplaire peut être emprunté. |
| En cours | Le prêt est ouvert et son échéance n’est pas dépassée. |
| En retard | La date prévue est passée et le livre n’a pas été rendu. |
| Rendu | Le retour est enregistré dans l’historique du prêt. |
| Indisponible | La maîtresse a retiré l’exemplaire de la circulation. |

### Trouver une information dans le menu Consulter

| Question | Où regarder |
| --- | --- |
| Quels livres la classe doit-elle encore rendre ? | **Liste des livres empruntés par la classe**. Le filtre **En retard** limite la liste aux échéances dépassées. |
| Que doit rendre un élève ? | **Liste des livres empruntés par un élève**. Choisir son nom pour voir ses prêts ouverts et leurs échéances. |
| Quels livres cet élève a-t-il déjà rendus ? | Depuis ses prêts, cliquer sur **Voir l’historique de cet élève**, puis sur **Rendus**. |
| Qui a déjà emprunté un livre précis ? | **Liste des élèves qui ont emprunté un livre**. Choisir le livre pour retrouver les emprunteurs et les dates de retour. |
| Un exemplaire est-il disponible ? | **Tous les livres**. Rechercher son titre ou choisir **Disponibles**, **En cours** ou **En retard**. Les exemplaires retirés restent visibles dans **Tous**. |

### Gérer les fiches

Dans **Gestion**, choisir une action sur la ligne **Élèves** ou **Livres**.

| Action | Élèves | Livres |
| --- | --- | --- |
| Ajouter | Saisir le prénom et le nom, vérifier le code unique proposé et ajouter une photo si souhaité. | Saisir le titre et ajouter éventuellement une couverture. Le nouvel exemplaire est disponible dès l’enregistrement. |
| Modifier | Sélectionner une fiche pour corriger l’identité, le code ou la photo. | Sélectionner un exemplaire pour modifier son titre ou sa couverture. |
| Supprimer ou retirer | **Supprimer** efface la fiche après confirmation, uniquement si l’élève n’a jamais emprunté de livre. | **Retirer** rend l’exemplaire indisponible et conserve sa fiche et son historique. Un livre emprunté doit d’abord être rendu. |

Pour remettre un livre en circulation, choisir **Livres → Modifier**, ouvrir sa fiche, cocher **Remettre ce livre en circulation**, puis enregistrer les modifications.

Les photos et les couvertures doivent être au format **JPEG ou PNG**, avec une taille maximale de **2 Mo** et une résolution maximale de **16 mégapixels**. Une image par défaut apparaît si aucune image n’est disponible.

## Comment le site enregistre les opérations

PHP lit et met à jour la base MySQL. JavaScript gère notamment les recherches, les filtres, la pagination et le retour automatique à l’accueil.

- Les tables `ELEVE` et `LIVRE` contiennent les fiches. Chaque exemplaire possède son propre identifiant, même lorsque plusieurs livres ont le même titre.
- La table `EMPRUNT` associe un élève à un exemplaire et conserve les dates d’emprunt, de retour prévu et de retour effectif. Tant que `DateRetour` est vide (`NULL`), le prêt reste ouvert.
- À chaque emprunt ou retour, le site met à jour le prêt et l’état du livre dans une même transaction. Si une opération échoue, les deux modifications sont annulées ensemble.
- Si un élève rend puis reprend le même exemplaire le jour où il l’a emprunté, le site rouvre le prêt du jour. L’historique conserve alors une seule ligne pour ce prêt.

Pour retrouver les réglages dans le code, la limite de prêts est définie par `MAX_EMPRUNTS` dans [fonction.php](fonction.php), le délai de retour dans [emprunt1.php](emprunt1.php) et le retour automatique par `RETOUR_AUTO` dans [script.js](script.js).
