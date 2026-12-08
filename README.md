<p align="center">
    <img src="art/logo.png" width="400" />
</p>

<p align="center">
    <img alt="Latest version" src="https://img.shields.io/github/v/release/brufdev/many-notes?label=version" />
    <img alt="PHP version" src="https://img.shields.io/badge/PHP-8.5-777BB4?logo=php" />
    <img alt="Tests" src="https://img.shields.io/github/check-runs/brufdev/many-notes/main?label=tests" />
    <img alt="License" src="https://img.shields.io/github/license/brufdev/many-notes" />
</p>

Many Notes is a Markdown note-taking web application designed for simplicity! Easily create or import your vaults and organize your thoughts right away.

It uses a database to power its features, but your files are also saved in the filesystem, giving you full control over your vault structure and ensuring easy access and portability.

Vaults are simply storage containers for your files, and Many Notes lets you choose to keep all your files in one vault or organize them into separate vaults.

## Preview

![Screenshot](./art/theme-light.png?raw=true)
*Light theme*

Try the [live demo](https://demo.manynotes.app), hosted by [Simafri](https://www.simafri.com/en/managed-vps/).

## Features

- **Multiple users**: Protect your files behind authentication
- **Multiple vaults per user**: Choose how to organize your files
- **OpenID Connect and OAuth**: Log in with most providers and link them to your account
- **Admin area**: Manage users, registration and account recovery
- **Collaboration**: Invite other users to access your vaults
- **Real-time updates**: See changes from other users and devices as they happen
- **File search**: Experience a fast and typo-tolerant search
- **Tree view explorer**: Fast navigation, downloads and other actions in the context menu
- **Advanced Markdown editor**: Write your Markdown notes faster
- **Automatic saving**: Focus on writing while your notes save as you type
- **Templates**: Maintain consistent formatting for your notes
- **Links/backlinks/tags**: Improve note organization by connecting related notes
- **Attachments**: View images, PDFs, audio and video alongside your notes
- **Export to PDF**: Convert your Markdown notes into shareable PDFs
- **Import/export vaults**: Back up and restore vaults without losing a single file
- **Automatic update check**: Notifies you when a new version is available
- **Starter vault**: Helps you get started with Many Notes
- **Light/dark theme**: Automatically selected based on your system settings
- **Progressive Web App**: Provides a native app-like experience

## Support

If you find this project useful, consider supporting its development:

<a href="https://www.buymeacoffee.com/brufdev" target="_blank">
    <img src="https://cdn.buymeacoffee.com/buttons/v2/default-blue.png" alt="Buy Me A Coffee" width="150">
</a>

## Installation

**Read the [upgrading guide](./UPGRADING.md) if you are upgrading from a previous version.**

> [!IMPORTANT]  
> It is recommended to run Many Notes behind a reverse proxy serving the application with HTTPS. This not only secures your traffic but also gives you access to additional features like PWA support or copying to clipboard from code blocks.

Download the [`compose.yaml`](./docker/compose.yaml) file:

```shell
curl -O https://raw.githubusercontent.com/brufdev/many-notes/main/docker/compose.yaml
```

Or create it with:

```yaml
services:
  app:
    image: brufdev/many-notes:latest
    restart: unless-stopped
    environment:
      - APP_URL=http://localhost:6683 # address used to access the application
      - PUID=1000 # host user id
      - PGID=1000 # host group id
    volumes:
      - ./database:/var/www/html/database/sqlite
      - ./logs:/var/www/html/storage/logs
      - ./private:/var/www/html/storage/app/private
      - ./typesense:/var/www/html/typesense
    ports:
      - 6683:8080
```

Many Notes runs as the user and group set by `PUID` and `PGID`, so the shared folders belong to your host user. Run `id -u` and `id -g` on the host to find your IDs. The folders are created next to `compose.yaml` on the first start.

Make sure to change the IDs and the address used to access the application. Feel free to change anything else if you know what you're doing, and read the customization section below before continuing. Then run:

```shell
docker compose up -d
```

Open the application address and create your account. The first account becomes the super admin, and registration turns off until you enable it in the admin settings.

To use PostgreSQL, MySQL, or MariaDB instead of SQLite, read the [different database guide](./docs/installation/docker-different-database.md).

## Customization

You can customize Many Notes by adding environment variables to the `compose.yaml` file.

### Custom URL (default: http://localhost:6683)

If you use a reverse proxy or change the port, set the application URL to the address you open in the browser. For example, if a reverse proxy serves Many Notes at `https://notes.example.com`, add:

```yaml
environment:
  - APP_URL=https://notes.example.com
```

### Custom upload size limit (default: 500M)

Increase the upload size limit to allow for the import of larger files. For example, if you want to increase the limit to 1 GB, add:

```yaml
environment:
  - PHP_POST_MAX_SIZE=1G
  - PHP_UPLOAD_MAX_FILE_SIZE=1G
```

### Custom unzipped import size limit (default: 1G)

Increase the unzipped size limit to allow for the import of larger vaults. For example, if you want to increase the limit to 5 GB, add:

```yaml
environment:
  - SETTINGS_IMPORT_MAX_UNZIPPED_SIZE=5G
```

### Enable OpenID Connect and OAuth providers

Many Notes authenticates with OpenID Connect, so it works with most login providers, such as Pocket ID, Keycloak, Authentik, Entra ID, Auth0, Okta, or Google.

For example, to enable Pocket ID, add:

```yaml
environment:
  - OIDC_NAME=Pocket ID # name shown on the login button
  - OIDC_CLIENT_ID=CLIENT_ID # change id
  - OIDC_CLIENT_SECRET=CLIENT_SECRET # change secret
  - OIDC_REDIRECT_URI=http://localhost:6683/oauth/oidc/callback # change domain
  - OIDC_BASE_URL=https://your-pocketid-url # change url
```

You can enable several OpenID Connect providers at the same time. Dedicated providers are also available for services like GitHub, GitLab, and Slack. Read the [OAuth documentation](./docs/customization/oauth.md) for both.

### Local authentication (default: true)

Disable local authentication by configuring an OAuth provider and specifying a URL to redirect after logout. For example, to use Pocket ID as the only authentication method, add:

```yaml
environment:
  # enabling the OpenID Connect provider:
  - OIDC_NAME=Pocket ID # name shown on the login button
  - OIDC_CLIENT_ID=CLIENT_ID # change id
  - OIDC_CLIENT_SECRET=CLIENT_SECRET # change secret
  - OIDC_REDIRECT_URI=http://localhost:6683/oauth/oidc/callback # change domain
  - OIDC_BASE_URL=https://your-pocketid-url # change url
  # disabling local authentication:
  - OIDC_POST_LOGOUT_REDIRECT_URI=https://your-pocketid-url/logout # change URL
  - SETTINGS_LOCAL_AUTH_ENABLED=false
```

### Custom email service

Configure an email service to send password reset emails by adding:

```yaml
environment:
  - MAIL_MAILER=smtp
  - MAIL_HOST=127.0.0.1
  - MAIL_PORT=2525
  - MAIL_USERNAME=null
  - MAIL_PASSWORD=null
  - MAIL_ENCRYPTION=null
  - MAIL_FROM_ADDRESS=hello@example.com
  - MAIL_FROM_NAME=Many Notes
```

## Frequently Asked Questions

Read the [FAQs](./docs/support/faqs.md) to find the answers to the most common questions.

## Contributing

If you're interested in contributing to Many Notes, please read the [contributing guide](./CONTRIBUTING.md) before submitting a pull request.

## License

This project is licensed under the MIT License. See the [LICENSE](./LICENSE) file for the full license text.
