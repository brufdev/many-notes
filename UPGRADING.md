# Upgrade guide

This guide will walk you through the necessary changes to upgrade from a previous version of Many Notes. Be sure to back up your data, especially before updates. If you need further help, consult the [FAQs](./docs/support/faqs.md), or if your question isn't answered there, please open an issue on GitHub.

## Upgrading from any version below 0.19

The service in the documented `compose.yaml` files is now called `app` instead of `php`, and all commands in the documentation use it.

Each install now generates its own keys on the first start, so everyone is logged out once after the update.

The installation guide now uses bind mounts. If you are using Docker volumes and want to keep using them, you can keep your `volumes:` entries in your `compose.yaml`. If you are using bind mounts, replace `build:` with `image: brufdev/many-notes:latest`, move the `UID` and `GID` build args to the `PUID` and `PGID` environment variables, and delete the `Dockerfile`. On the first start, Many Notes changes the owner of the shared folders to `PUID` and `PGID`. Read the [installation guide](./README.md#installation) for the instructions.

Styles and scripts now load from the address you use to open Many Notes, not always from `APP_URL`. If pages load without styles behind a reverse proxy, read the [FAQs](./docs/support/faqs.md#the-page-loads-without-styles-behind-a-reverse-proxy).

**Settings** in the user menu is now **Admin**, which opens the admin area with the settings and the list of users.

### Accounts and logging in

Logging in with a provider no longer links it to an existing account with the same email. Accounts that are already linked keep working. Read [accounts](./docs/customization/oauth.md#accounts) for the new rules.

Earlier versions did link by email, so ask your users to check **Linked accounts** in the user menu and remove anything they don't recognize.

Before removing their last linked account, users must log in with their password once.

Accounts created through a provider before this version have a password that nobody knows. Users who need one can use **Forgot password** if email is configured, or ask an admin for a [password reset link](./docs/support/faqs.md#a-user-cant-log-in).

Emails saved by earlier provider logins may contain capitals, which blocks logging in with a password. Users can fix this in **Profile**, and admins on the **Users** tab of the admin area.

When local authentication is disabled, logging in with a password, registering, and resetting a password are now blocked. Logging in with a provider also no longer copies its name and email to the account.

## Upgrading from any version below 0.11

Enabling or disabling registration has been moved from the compose.yaml file to the admin settings on the frontend. If registration was previously disabled, you will need to disable it again after the update.

## Upgrading from any version below 0.9

Version 0.9 introduces an improved search feature powered by Typesense, which requires mounting a new directory to persist Typesense data when the container is down. Additionally, the `compose.yaml` file has been simplified, as the `ASSET_URL` environment variable and the `public` and `sessions` directories are no longer needed.

If you upgraded without mounting the Typesense directory, the search feature will return no results after the next container restart. Please refer to the [FAQs](./docs/support/faqs.md#the-search-feature-is-not-returning-any-results) for instructions on how to resolve this issue.

## Upgrading from any version below 0.7

Version 0.7 changes the location of the SQLite database file to support both Docker volumes and bind mounts. The database file is now located in the `database/sqlite` directory.

## Upgrading from any version below 0.4

Version 0.4 introduces **breaking changes** in how the vaults are saved. Stop the containers and back up your data before proceeding.

Notes were only saved in the database, but starting from v0.4, they are also saved in the filesystem. In case of database corruption, the `private` directory will now contain a complete copy of all vaults.

The installation instructions now recommend using bind mounts instead of Docker volumes, and SQLite instead of MariaDB. This change is intended to simplify the installation process. However, you can still use Docker volumes or MariaDB if you prefer.

The best way to upgrade is to export all vaults from the UI in v0.3 and then import them after a fresh installation of the new version. If you updated the Docker image before exporting the vaults, you can downgrade to v0.3 by using the corresponding tag.
