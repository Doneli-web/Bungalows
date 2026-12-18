# Notes du binôme

**Binôme :** Itokiana RABARIVELONJATOVO ZELIARILALA Itokiana (A) et Solofo Tsirimanana Doneli ANDRIAMANASAINA (B)
**Groupe / classe :** B / L3

## Répartition du travail

| Niveau | Personne A | Personne B |
|---|---|---|
| 1 | R1, R3, R4 | R2 |
| 2 | R5, R6, R7 | R8, R9, 10, R11, R12 |
| 3 | | |

## Architecture choisie

Classes créées dans `src/` et rôle de chacune (une ligne par classe).

| Classe | Rôle |
|---|---|
| `Reservation` | Annule logiquement une réservation, détermine le taux selon le nombre de jours et la haute saison de la nuit d'arrivée, puis enregistre pénalité et remboursement. |

## Cas limites repérés (au moins 5)

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
|---|---|---|---|---|
| 1 | | | | |

## Table de décision de l'annulation

| Jours avant l'arrivée | Hors haute saison | Haute saison |
|---|---|---|
| 14 ou plus (28 ou plus en haute saison) | 0 % | 0 % |
| 7 à 13 (14 à 27 en haute saison) | 30 % | 30 % |
| 2 à 6 (4 à 13 en haute saison) | 70 % | 70 % |
| 1 ou moins (3 ou moins en haute saison) | 100 % | 100 % |

## Réponses aux questions

1. 
2. 

## Bogue le plus instructif

Cinq lignes : le symptôme, la cause, la correction.
