# Journal de bord individuel

**Nom et prénom :** RABARIVELONJATOVO ZELIARILALA Itokiana
**Numéro étudiant :** ETU003900
**Binôme avec :**  ANDRIAMANASAINA Solofo Tsirimanana Doneli (ETU004160)

## Mode d'emploi

1. Copiez ce modèle sous le nom `journal-ETU` suivi de **votre** numéro, par exemple `journal/journal-ETU1234.md`. Chaque personne du binôme tient **son propre** journal : deux fichiers, aucun conflit à la fusion.
2. Remplissez-le **au fil du travail**, une ligne par commit important (au moins un par tâche, et un par relecture croisée).
3. Le hash s'obtient avec `git log --oneline` : recopiez les 7 premiers caractères du commit qui contient le travail décrit. Il n'est connu qu'après le commit : ajoutez-le au journal, puis validez le journal dans le commit suivant.
4. Validez et poussez le fichier avec le reste (`git push`) : il fait partie du dépôt public.

Messages de commit : une phrase courte en français, à l'infinitif ou au nom. Exemple : `Ajout du contrôle de capacité`.

## Journal

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 0 | *(exemple)* 18/12 10h50 | 1 | Contrôle de capacité (R3) | `a1b2c3d` | Vanille 2/5 : refus | Oubli de l'arrondi supérieur, corrigé |
| 1 | 18/12 11h50 | 1 | Disponibilité et validité (R1) | `855f521` | | |
| 2 | 18/12 11h54| 1 | Disponibilité et validité (R1) | `9bf8494` | | Modification de la fonction pour qu'elle soit boolean |
| 3 | 18/12 12h15| 1 | Disponibilité et validité (R1) | `c32d252 ` | | |
| 4 | 18/12 13h29 | 1 | Disponibilité et validité (R1) | `21b48c8` | | |
| 5 | 18/12 14h10 | 1 | Disponibulité et validité (R1) | `b1882fc` | | |
| 6 | 18/12 15h08 | 2 | Tarification (R5) | `72534b2` | | |
| 7 | 18/12 15h27 | 2 | Tarification (R6) | `2cf6012` | | Modification de la fonction getPourcentage en getPourcentageParIntervalle pour obtenir une liste de toutes les pourcentages par intervalles de date donnée |
| 8 | 18/12 15h40 | 2 | Tarification (R7) | `79fea53` | | |
| 9 | 18/12 16h40 | 3 | Annulation selon les règles de saison (R13, R14) | ` 4ceb00c` | Rakoto J-14/J-7/J-5 ; haute saison J-28/J-13/J-4/J-3 | |

## Relectures croisées

À la fin de chaque niveau, relisez le code de votre binôme et notez ici une remarque.

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | | | |
| 2 | | | |
| 3 | | | |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` | `1664fe5` |
| 2 | `niveau-2` | `8036b7f` |
| 3 | `niveau-3` | |
