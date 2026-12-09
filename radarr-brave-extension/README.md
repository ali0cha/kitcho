# Radarr – Ajouter la sélection (Brave / Chromium)

Sélectionne du texte sur une page, clic droit :

- **Ajouter « … » à Radarr** : cherche le titre via l'API Radarr et ajoute le premier résultat
  (dossier racine / profil de qualité configurables). Une notification confirme le film ajouté.
- **Rechercher « … » dans Radarr** : ouvre Radarr sur l'écran « Ajouter un film » avec la recherche pré-remplie
  (pratique quand le premier résultat risque d'être ambigu).

## Installation
1. Ouvre `brave://extensions`, active le **Mode développeur**.
2. **Charger l'extension non empaquetée** → choisis ce dossier (`radarr-brave-extension`).
3. La page d'options s'ouvre : saisis l'URL de Radarr et la clé API, clique **Tester la connexion**,
   choisis dossier racine et profil, puis **Enregistrer**. Brave te demandera d'autoriser l'accès à ton serveur Radarr.

## Notes
- Si Radarr est en HTTP sur ton réseau local, ça fonctionne (permission demandée uniquement pour cette adresse).
- Si un film est déjà dans la bibliothèque, une notification l'indique sans rien dupliquer.
