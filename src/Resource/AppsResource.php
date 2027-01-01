<?php

declare(strict_types=1);

namespace GoSuccess\Enhance\Resource;

use GoSuccess\Enhance\Base\AbstractResource;
use GoSuccess\Enhance\DTO\EnvironmentVariable;
use GoSuccess\Enhance\DTO\InstallableWebsiteAppsFullListing;
use GoSuccess\Enhance\DTO\ListedPersistentApp;
use GoSuccess\Enhance\DTO\N8nAdminCredentials;
use GoSuccess\Enhance\DTO\N8nAdminCredentialsBody;
use GoSuccess\Enhance\DTO\N8nAdminEmailBody;
use GoSuccess\Enhance\DTO\N8nAdminPasswordBody;
use GoSuccess\Enhance\DTO\NewResourceUuid;
use GoSuccess\Enhance\DTO\NewWebsiteApp;
use GoSuccess\Enhance\DTO\OpenclawDeviceList;
use GoSuccess\Enhance\DTO\OpenclawInfo;
use GoSuccess\Enhance\DTO\OpenclawProviderKeys;
use GoSuccess\Enhance\DTO\PersistentApp;
use GoSuccess\Enhance\DTO\UpdatePersistentApp;
use GoSuccess\Enhance\DTO\UpdatePersistentAppEnv;
use GoSuccess\Enhance\DTO\WebsiteAppsFullListing;
use GoSuccess\Enhance\Enum\HttpMethod;

/**
 * Operations for the "apps" section of the Enhance API.
 */
final class AppsResource extends AbstractResource
{
    /**
     * Get all installable applications
     *
     * Returns all installable applications. Note that what apps can be installed on a website is ultimately decided by customer's subscription.
     * See operationId `getInstallableApps`.
     *
     * @link https://apidocs.enhance.com/#/apps/getGlobalInstallableApps
     * GET /utils/installable-apps
     *
     * @throws \GoSuccess\Enhance\Exception\ApiException
     * @return InstallableWebsiteAppsFullListing|null
     */
    public function getGlobalInstallableApps(): ?InstallableWebsiteAppsFullListing
    {
        $response = $this->client->request(HttpMethod::GET, '/utils/installable-apps');

        return \is_array($response->decoded) ? InstallableWebsiteAppsFullListing::fromArray($response->decoded) : null;
    }

    /**
     * Get installable website applications
     *
     * Returns all installable applications under the subscription.
     *
     * @link https://apidocs.enhance.com/#/apps/getInstallableApps
     * GET /orgs/{org_id}/subscriptions/{subscription_id}/installable-apps
     *
     * @param float $subscriptionId The id of the subscription.
     * @param string|null $orgId Organization id (defaults to the configured organization)
     * @throws \GoSuccess\Enhance\Exception\ApiException
     * @return InstallableWebsiteAppsFullListing|null
     */
    public function getInstallableApps(
        float $subscriptionId,
        ?string $orgId = null,
    ): ?InstallableWebsiteAppsFullListing {
        $orgId = $this->orgId($orgId);
        $response = $this->client->request(HttpMethod::GET, "/orgs/{$this->segment($orgId)}/subscriptions/{$subscriptionId}/installable-apps");

        return \is_array($response->decoded) ? InstallableWebsiteAppsFullListing::fromArray($response->decoded) : null;
    }

    /**
     * Get website applications
     *
     * Returns all applications installed on this website.
     * Session holder must be at least a `SuperAdmin` in this org or a parent org, or be a member in this org that has access to the website.
     *
     * @link https://apidocs.enhance.com/#/apps/getWebsiteApps
     * GET /orgs/{org_id}/websites/{website_id}/apps
     *
     * @param string $websiteId The id of the website.
     * @param string|null $orgId Organization id (defaults to the configured organization)
     * @throws \GoSuccess\Enhance\Exception\ApiException
     * @return WebsiteAppsFullListing|null
     */
    public function getWebsiteApps(string $websiteId, ?string $orgId = null): ?WebsiteAppsFullListing
    {
        $orgId = $this->orgId($orgId);
        $response = $this->client->request(HttpMethod::GET, "/orgs/{$this->segment($orgId)}/websites/{$this->segment($websiteId)}/apps");

        return \is_array($response->decoded) ? WebsiteAppsFullListing::fromArray($response->decoded) : null;
    }

    /**
     * Create website applications
     *
     * Creates a new application for website.
     * Note that if the installed app is WordPress, this endpoint will enable PHP for the website if it isn't already.
     * Session holder must be at least a `SuperAdmin` in this org or a parent org, or be a member in this org that has access to the website.
     *
     * @link https://apidocs.enhance.com/#/apps/createWebsiteApp
     * POST /orgs/{org_id}/websites/{website_id}/apps
     *
     * @param string $websiteId The id of the website.
     * @param NewWebsiteApp $newWebsiteApp
     * @param string|null $orgId Organization id (defaults to the configured organization)
     * @throws \GoSuccess\Enhance\Exception\ApiException
     * @return NewResourceUuid|null
     */
    public function createWebsiteApp(
        string $websiteId,
        NewWebsiteApp $newWebsiteApp,
        ?string $orgId = null,
    ): ?NewResourceUuid {
        $orgId = $this->orgId($orgId);
        $response = $this->client->request(HttpMethod::POST, "/orgs/{$this->segment($orgId)}/websites/{$this->segment($websiteId)}/apps", [], $newWebsiteApp);

        return \is_array($response->decoded) ? NewResourceUuid::fromArray($response->decoded) : null;
    }

    /**
     * Delete website app
     *
     * Deletes an existing website app. Unless `backupBeforeOperation=false` query param is sent, it runs a website backup before deleting the app.
     * Session holder must be at least a `SuperAdmin` in this org or a parent org, or be a member in this org that has access to the website.
     *
     * @link https://apidocs.enhance.com/#/apps/deleteWebsiteApp
     * DELETE /orgs/{org_id}/websites/{website_id}/apps/{app_id}
     *
     * @param string $websiteId The id of the website.
     * @param string $appId The id of the app.
     * @param bool|null $backupBeforeOperation Whether a backup should be ran before the endpoint operation is executed.
     * @param string|null $orgId Organization id (defaults to the configured organization)
     * @throws \GoSuccess\Enhance\Exception\ApiException
     * @return bool True on success
     */
    public function deleteWebsiteApp(
        string $websiteId,
        string $appId,
        ?bool $backupBeforeOperation = null,
        ?string $orgId = null,
    ): bool {
        $orgId = $this->orgId($orgId);
        $query = [
            'backupBeforeOperation' => $backupBeforeOperation,
        ];
        $response = $this->client->request(HttpMethod::DELETE, "/orgs/{$this->segment($orgId)}/websites/{$this->segment($websiteId)}/apps/{$this->segment($appId)}", $query);

        return $response->isSuccess;
    }

    /**
     * Get website persistent applications
     *
     * List all persistent applications belonging to this website
     *
     * @link https://apidocs.enhance.com/#/apps/getWebsitePersistentApps
     * GET /websites/{website_id}/apps/persistent
     *
     * @param string $websiteId The id of the website.
     * @throws \GoSuccess\Enhance\Exception\ApiException
     * @return ListedPersistentApp[]
     */
    public function getWebsitePersistentApps(string $websiteId): array
    {
        $response = $this->client->request(HttpMethod::GET, "/websites/{$this->segment($websiteId)}/apps/persistent");

        return array_map(static fn (array $item): ListedPersistentApp => ListedPersistentApp::fromArray($item), (array)($response->decoded ?? []));
    }

    /**
     * Create a persistent application
     *
     * Create an application that will be started automatically within the website container and restarted if it fails.  Set a port to proxy from the web server to the running application.
     *
     * @link https://apidocs.enhance.com/#/apps/createWebsitePersistentApp
     * POST /websites/{website_id}/apps/persistent
     *
     * @param string $websiteId The id of the website.
     * @param PersistentApp $persistentApp
     * @throws \GoSuccess\Enhance\Exception\ApiException
     * @return bool True on success
     */
    public function createWebsitePersistentApp(string $websiteId, PersistentApp $persistentApp): bool
    {
        $response = $this->client->request(HttpMethod::POST, "/websites/{$this->segment($websiteId)}/apps/persistent", [], $persistentApp);

        return $response->isSuccess;
    }

    /**
     * Get the log for a persistent app
     *
     * @link https://apidocs.enhance.com/#/apps/getWebsitePersistentAppLog
     * GET /websites/{website_id}/apps/persistent/{app_id}
     *
     * @param string $websiteId The id of the website.
     * @param string $appId The id of the app.
     * @throws \GoSuccess\Enhance\Exception\ApiException
     * @return string|null
     */
    public function getWebsitePersistentAppLog(string $websiteId, string $appId): ?string
    {
        $response = $this->client->request(HttpMethod::GET, "/websites/{$this->segment($websiteId)}/apps/persistent/{$this->segment($appId)}");

        return $response->text;
    }

    /**
     * Get the environment variables of a persistent app
     *
     * The environment variables of this application with their values, ordered by name.
     * The values are secrets: this is the only endpoint that returns them.
     *
     * @link https://apidocs.enhance.com/#/apps/getWebsitePersistentAppEnv
     * GET /websites/{website_id}/apps/persistent/{app_id}/env
     *
     * @param string $websiteId The id of the website.
     * @param string $appId The id of the app.
     * @throws \GoSuccess\Enhance\Exception\ApiException
     * @return EnvironmentVariable[]
     */
    public function getWebsitePersistentAppEnv(string $websiteId, string $appId): array
    {
        $response = $this->client->request(HttpMethod::GET, "/websites/{$this->segment($websiteId)}/apps/persistent/{$this->segment($appId)}/env");

        return array_map(static fn (array $item): EnvironmentVariable => EnvironmentVariable::fromArray($item), (array)($response->decoded ?? []));
    }

    /**
     * Replace the environment variables of a persistent app
     *
     * Replace the whole environment variable map of this application; the values are handed
     * to the process started by appinit. Send an UnsetType as env to delete every variable.
     *
     * @link https://apidocs.enhance.com/#/apps/updateWebsitePersistentAppEnv
     * PATCH /websites/{website_id}/apps/persistent/{app_id}/env
     *
     * @param string $websiteId The id of the website.
     * @param string $appId The id of the app.
     * @param UpdatePersistentAppEnv $updatePersistentAppEnv
     * @throws \GoSuccess\Enhance\Exception\ApiException
     * @return bool True on success
     */
    public function updateWebsitePersistentAppEnv(
        string $websiteId,
        string $appId,
        UpdatePersistentAppEnv $updatePersistentAppEnv,
    ): bool {
        $response = $this->client->request(HttpMethod::PATCH, "/websites/{$this->segment($websiteId)}/apps/persistent/{$this->segment($appId)}/env", [], $updatePersistentAppEnv);

        return $response->isSuccess;
    }

    /**
     * Update a persistent application
     *
     * Update settings for this application, for example startMode
     *
     * @link https://apidocs.enhance.com/#/apps/updateWebsitePersistentApp
     * PATCH /websites/{website_id}/apps/persistent/{app_id}
     *
     * @param string $websiteId The id of the website.
     * @param string $appId The id of the app.
     * @param UpdatePersistentApp $updatePersistentApp
     * @throws \GoSuccess\Enhance\Exception\ApiException
     * @return bool True on success
     */
    public function updateWebsitePersistentApp(
        string $websiteId,
        string $appId,
        UpdatePersistentApp $updatePersistentApp,
    ): bool {
        $response = $this->client->request(HttpMethod::PATCH, "/websites/{$this->segment($websiteId)}/apps/persistent/{$this->segment($appId)}", [], $updatePersistentApp);

        return $response->isSuccess;
    }

    /**
     * Delete a persistent app
     *
     * @link https://apidocs.enhance.com/#/apps/deleteWebsitePersistentApp
     * DELETE /websites/{website_id}/apps/persistent/{app_id}
     *
     * @param string $websiteId The id of the website.
     * @param string $appId The id of the app.
     * @throws \GoSuccess\Enhance\Exception\ApiException
     * @return bool True on success
     */
    public function deleteWebsitePersistentApp(string $websiteId, string $appId): bool
    {
        $response = $this->client->request(HttpMethod::DELETE, "/websites/{$this->segment($websiteId)}/apps/persistent/{$this->segment($appId)}");

        return $response->isSuccess;
    }

    /**
     * Install nvm and default stable node to this website
     *
     * @link https://apidocs.enhance.com/#/apps/installNvm
     * POST /websites/{website_id}/apps/node
     *
     * @param string $websiteId The id of the website.
     * @throws \GoSuccess\Enhance\Exception\ApiException
     * @return bool True on success
     */
    public function installNvm(string $websiteId): bool
    {
        $response = $this->client->request(HttpMethod::POST, "/websites/{$this->segment($websiteId)}/apps/node");

        return $response->isSuccess;
    }

    /**
     * Get possible versions of node to install from nvm
     *
     * @link https://apidocs.enhance.com/#/apps/getPossibleNodeVersions
     * GET /websites/{website_id}/apps/node/possible_versions
     *
     * @param string $websiteId The id of the website.
     * @throws \GoSuccess\Enhance\Exception\ApiException
     * @return array<int, mixed>
     */
    public function getPossibleNodeVersions(string $websiteId): array
    {
        $response = $this->client->request(HttpMethod::GET, "/websites/{$this->segment($websiteId)}/apps/node/possible_versions");

        return (array)($response->decoded ?? []);
    }

    /**
     * List installed Node versions with NVM
     *
     * @link https://apidocs.enhance.com/#/apps/listInstalledNodeVersions
     * GET /websites/{website_id}/apps/node/versions
     *
     * @param string $websiteId The id of the website.
     * @throws \GoSuccess\Enhance\Exception\ApiException
     * @return array<int, mixed>
     */
    public function listInstalledNodeVersions(string $websiteId): array
    {
        $response = $this->client->request(HttpMethod::GET, "/websites/{$this->segment($websiteId)}/apps/node/versions");

        return (array)($response->decoded ?? []);
    }

    /**
     * Install a specific version of Node with NVM
     *
     * @link https://apidocs.enhance.com/#/apps/installNodeVersion
     * POST /websites/{website_id}/apps/node/versions
     *
     * @param string $websiteId The id of the website.
     * @param string $value
     * @throws \GoSuccess\Enhance\Exception\ApiException
     * @return bool True on success
     */
    public function installNodeVersion(string $websiteId, ?string $value): bool
    {
        $response = $this->client->request(HttpMethod::POST, "/websites/{$this->segment($websiteId)}/apps/node/versions", [], $value);

        return $response->isSuccess;
    }

    /**
     * Set default node version
     *
     * @link https://apidocs.enhance.com/#/apps/setDefaultNodeVersion
     * PUT /websites/{website_id}/apps/node/versions/default
     *
     * @param string $websiteId The id of the website.
     * @param string $value
     * @throws \GoSuccess\Enhance\Exception\ApiException
     * @return bool True on success
     */
    public function setDefaultNodeVersion(string $websiteId, ?string $value): bool
    {
        $response = $this->client->request(HttpMethod::PUT, "/websites/{$this->segment($websiteId)}/apps/node/versions/default", [], $value);

        return $response->isSuccess;
    }

    /**
     * Get Openclaw info (if installed)
     *
     * @link https://apidocs.enhance.com/#/apps/getWebsiteOpenclawInfo
     * GET /websites/{website_id}/openclaw/info
     *
     * @param string $websiteId The id of the website.
     * @throws \GoSuccess\Enhance\Exception\ApiException
     * @return OpenclawInfo|null
     */
    public function getWebsiteOpenclawInfo(string $websiteId): ?OpenclawInfo
    {
        $response = $this->client->request(HttpMethod::GET, "/websites/{$this->segment($websiteId)}/openclaw/info");

        return \is_array($response->decoded) ? OpenclawInfo::fromArray($response->decoded) : null;
    }

    /**
     * Generate SSO URL for Openclaw and 302 redirect
     *
     * The redirect is not followed, so the generated SSO URL is returned from
     * the response's Location header.
     *
     * @link https://apidocs.enhance.com/#/apps/openclawSso
     * GET /websites/{website_id}/openclaw/sso
     *
     * @param string $websiteId The id of the website.
     * @throws \GoSuccess\Enhance\Exception\ApiException
     * @return string|null The SSO URL, or null if the response carried no Location header
     */
    public function openclawSso(string $websiteId): ?string
    {
        $response = $this->client->request(HttpMethod::GET, "/websites/{$this->segment($websiteId)}/openclaw/sso");

        return $response->location;
    }

    /**
     * List Openclaw devices
     *
     * @link https://apidocs.enhance.com/#/apps/openclawDeviceList
     * GET /websites/{website_id}/openclaw/devices
     *
     * @param string $websiteId The id of the website.
     * @throws \GoSuccess\Enhance\Exception\ApiException
     * @return OpenclawDeviceList|null
     */
    public function openclawDeviceList(string $websiteId): ?OpenclawDeviceList
    {
        $response = $this->client->request(HttpMethod::GET, "/websites/{$this->segment($websiteId)}/openclaw/devices");

        return \is_array($response->decoded) ? OpenclawDeviceList::fromArray($response->decoded) : null;
    }

    /**
     * Approve a device request
     *
     * @link https://apidocs.enhance.com/#/apps/approveOpenclawDevice
     * PUT /websites/{website_id}/openclaw/approve
     *
     * @param string $websiteId The id of the website.
     * @param string $value Device request ID.
     * @throws \GoSuccess\Enhance\Exception\ApiException
     * @return bool True on success
     */
    public function approveOpenclawDevice(string $websiteId, string $value): bool
    {
        $response = $this->client->request(HttpMethod::PUT, "/websites/{$this->segment($websiteId)}/openclaw/approve", [], $value);

        return $response->isSuccess;
    }

    /**
     * Set device auth for Openclaw installation
     *
     * @link https://apidocs.enhance.com/#/apps/setOpenclawDeviceAuth
     * PUT /websites/{website_id}/openclaw/device_auth_enabled
     *
     * @param string $websiteId The id of the website.
     * @param bool $value Device enabled boolean.
     * @throws \GoSuccess\Enhance\Exception\ApiException
     * @return bool True on success
     */
    public function setOpenclawDeviceAuth(string $websiteId, bool $value): bool
    {
        $response = $this->client->request(HttpMethod::PUT, "/websites/{$this->segment($websiteId)}/openclaw/device_auth_enabled", [], $value);

        return $response->isSuccess;
    }

    /**
     * Rotate the auth token for Openclaw to a new random token
     *
     * @link https://apidocs.enhance.com/#/apps/rotateOpenclawAuthToken
     * POST /websites/{website_id}/openclaw/rotate_token
     *
     * @param string $websiteId The id of the website.
     * @throws \GoSuccess\Enhance\Exception\ApiException
     * @return string|null The new token
     */
    public function rotateOpenclawAuthToken(string $websiteId): ?string
    {
        $response = $this->client->request(HttpMethod::POST, "/websites/{$this->segment($websiteId)}/openclaw/rotate_token");

        return $response->decoded === null ? null : (string)$response->decoded;
    }

    /**
     * List configured provider keys
     *
     * @link https://apidocs.enhance.com/#/apps/getOpenclawProviderKeys
     * GET /websites/{website_id}/openclaw/provider_keys
     *
     * @param string $websiteId The id of the website.
     * @throws \GoSuccess\Enhance\Exception\ApiException
     * @return OpenclawProviderKeys|null
     */
    public function getOpenclawProviderKeys(string $websiteId): ?OpenclawProviderKeys
    {
        $response = $this->client->request(HttpMethod::GET, "/websites/{$this->segment($websiteId)}/openclaw/provider_keys");

        return \is_array($response->decoded) ? OpenclawProviderKeys::fromArray($response->decoded) : null;
    }

    /**
     * Set configured provider keys
     *
     * @link https://apidocs.enhance.com/#/apps/setOpenclawProviderKeys
     * PUT /websites/{website_id}/openclaw/provider_keys
     *
     * @param string $websiteId The id of the website.
     * @param OpenclawProviderKeys $openclawProviderKeys Openclaw API provider keys.
     * @throws \GoSuccess\Enhance\Exception\ApiException
     * @return bool True on success
     */
    public function setOpenclawProviderKeys(string $websiteId, OpenclawProviderKeys $openclawProviderKeys): bool
    {
        $response = $this->client->request(HttpMethod::PUT, "/websites/{$this->segment($websiteId)}/openclaw/provider_keys", [], $openclawProviderKeys);

        return $response->isSuccess;
    }

    /**
     * Get possible versions of node to install from nvm
     *
     * @link https://apidocs.enhance.com/#/apps/getGlobalPossibleNodeVersions
     * GET /utils/possible_node_versions
     *
     * @throws \GoSuccess\Enhance\Exception\ApiException
     * @return string[]
     */
    public function getGlobalPossibleNodeVersions(): array
    {
        $response = $this->client->request(HttpMethod::GET, '/utils/possible_node_versions');

        return array_values(array_map('strval', (array)($response->decoded ?? [])));
    }

    /**
     * Get the n8n instance owner
     *
     * Returns the email of the n8n instance owner. The password is never returned.
     *
     * @link https://apidocs.enhance.com/#/apps/getN8nAdminCredentials
     * GET /websites/{website_id}/n8n/admin_credentials
     *
     * @param string $websiteId The id of the website.
     * @throws \GoSuccess\Enhance\Exception\ApiException
     * @return N8nAdminCredentials|null
     */
    public function getN8nAdminCredentials(string $websiteId): ?N8nAdminCredentials
    {
        $response = $this->client->request(HttpMethod::GET, "/websites/{$this->segment($websiteId)}/n8n/admin_credentials");

        return \is_array($response->decoded) ? N8nAdminCredentials::fromArray($response->decoded) : null;
    }

    /**
     * Set the n8n instance owner
     *
     * @link https://apidocs.enhance.com/#/apps/setN8nAdminCredentials
     * PUT /websites/{website_id}/n8n/admin_credentials
     *
     * @param string $websiteId The id of the website.
     * @param N8nAdminCredentialsBody $n8nAdminCredentialsBody The n8n instance owner's email and new password.
     * @throws \GoSuccess\Enhance\Exception\ApiException
     * @return bool True on success
     */
    public function setN8nAdminCredentials(string $websiteId, N8nAdminCredentialsBody $n8nAdminCredentialsBody): bool
    {
        $response = $this->client->request(HttpMethod::PUT, "/websites/{$this->segment($websiteId)}/n8n/admin_credentials", [], $n8nAdminCredentialsBody);

        return $response->isSuccess;
    }

    /**
     * Change the n8n instance owner's email
     *
     * The stored password hash is kept as is.
     *
     * @link https://apidocs.enhance.com/#/apps/setN8nAdminEmail
     * PUT /websites/{website_id}/n8n/admin_email
     *
     * @param string $websiteId The id of the website.
     * @param N8nAdminEmailBody $n8nAdminEmailBody The new instance owner's email.
     * @throws \GoSuccess\Enhance\Exception\ApiException
     * @return bool True on success
     */
    public function setN8nAdminEmail(string $websiteId, N8nAdminEmailBody $n8nAdminEmailBody): bool
    {
        $response = $this->client->request(HttpMethod::PUT, "/websites/{$this->segment($websiteId)}/n8n/admin_email", [], $n8nAdminEmailBody);

        return $response->isSuccess;
    }

    /**
     * Change the n8n instance owner's password
     *
     * The stored email is kept as is.
     *
     * @link https://apidocs.enhance.com/#/apps/setN8nAdminPassword
     * PUT /websites/{website_id}/n8n/admin_password
     *
     * @param string $websiteId The id of the website.
     * @param N8nAdminPasswordBody $n8nAdminPasswordBody The new instance owner's password.
     * @throws \GoSuccess\Enhance\Exception\ApiException
     * @return bool True on success
     */
    public function setN8nAdminPassword(string $websiteId, N8nAdminPasswordBody $n8nAdminPasswordBody): bool
    {
        $response = $this->client->request(HttpMethod::PUT, "/websites/{$this->segment($websiteId)}/n8n/admin_password", [], $n8nAdminPasswordBody);

        return $response->isSuccess;
    }
}
