# Stubborn

Application développé avec Symphony (Encore en développement)

## Prérequis

- PHP 8.4
- Composer
- Node.js et NPM
- Mysql (MariaDB 10.4.32)

### Installation

### 1. Cloner le projet (Encore en développement)

```bash
git clone https://github.com/Olbor-dev/stubborn.git
```

### 2. Installer Composer
```bash
composer install
```

### 3. Lancer le server de BDD

- Configurer la connexion à la base de donnée dans le fichier .env && || .env.local

```bash
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate
```

### 4. Créer l'administrateur (ou accès car en développement)

Commande à personnaliser (email && mot de passe)

```bash
php bin/console app:create exemple@email.xxx MotdepasseExemple "Super Admin"
```

Comme la base est en développement actuellement :
- Accès : /admin (Ident : admin@site.com // Mdp : MotDePasseUltraFort)
- Accès : /user (Ident : user@user.com // Mdp : UserUser)

### 5. Avoir des comptes Mailtrap et Stripe

### Lancer l'application

```bash
symfony serve
```









