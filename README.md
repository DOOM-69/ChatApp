# ChatHub

Application de chat PHP et MySQL avec comptes utilisateurs, messages texte et pièces jointes photo/vidéo.

## Prérequis

- PHP 8.0 ou plus récent, avec PDO MySQL et l’extension Fileinfo
- MySQL 5.7+ ou MariaDB 10.4+
- Un serveur web configuré pour servir PHP (Apache ou Nginx)

## Installation locale

1. Créez une base de données et importez `schema.sql` (le script crée la base `chat_app`).
2. Configurez les variables d’environnement `DB_HOST`, `DB_NAME`, `DB_USER` et `DB_PASSWORD`. `.env.example` montre les noms attendus ; PHP ne charge pas automatiquement ce fichier.
3. Autorisez le compte du serveur web à créer des dossiers sous `uploads/`.
4. Vérifiez dans la configuration PHP que `file_uploads` est activé et que `upload_max_filesize` et `post_max_size` permettent au moins 26 Mo.
5. Démarrez le serveur depuis la racine du projet avec `php -S 127.0.0.1:8000`, puis ouvrez http://127.0.0.1:8000.

Créez un compte depuis la page d’inscription. Pour un déploiement public, utilisez un compte MySQL dédié, HTTPS et un serveur de production plutôt que le serveur PHP intégré.

## Médias dans le chat

Le chat accepte les images JPEG, PNG, GIF et WebP, ainsi que les vidéos MP4, WebM et MOV, jusqu’à 25 Mo. Le serveur vérifie le type MIME détecté et génère le nom du fichier ; le nom fourni par le navigateur n’est jamais utilisé comme chemin. Les médias sont stockés localement dans `uploads/media/` et diffusés par `media.php` après vérification de la session. Le dossier `uploads/` bloque l’accès direct aux fichiers sous Apache ; configurez la même interdiction sur Nginx.

Les limites PHP du serveur doivent être supérieures à la limite applicative pour que l’upload parvienne au code PHP. Le serveur web doit aussi empêcher l’exécution de scripts dans `uploads/` (les règles Apache sont fournies dans `uploads/.htaccess`; configurez l’équivalent sur Nginx).

## Base de données

Le fichier `schema.sql` est le schéma de référence pour une installation neuve. Le dépôt ne contient pas de sauvegarde de base avec données personnelles. Si vous avez déjà une base locale, sauvegardez-la avant d’importer le schéma et vérifiez que la table `messages` possède les colonnes `user_id`, `content`, `media_path`, `media_type` et `created_at`.
