<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

declare(strict_types=1);

namespace webservice_elediamcp\local\oauth;

use webservice_elediamcp\local\suite_switch;

/**
 * The OAuth 2.0 Protected Resource Metadata document (RFC 9728) of the MCP server.
 *
 * Both addresses answer with it: `.well-known/oauth-protected-resource.php` and `oauth/protected-resource.php`,
 * the one the `WWW-Authenticate` header announces (#245).
 *
 * @package     webservice_elediamcp
 * @copyright   2026 eLeDia GmbH, Berlin
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class resource_metadata {
    /**
     * The document as an array, or null when the suite switched the resource off.
     *
     * @return array|null
     */
    public static function document(): ?array {
        global $CFG;

        // Switched off in the suite: the resource answers nothing, so announce nothing.
        if (suite_switch::is_off()) {
            return null;
        }

        $authorizationservers = [];
        if (service::is_enabled()) {
            $authorizationservers[] = service::issuer();
        }

        return [
            'resource' => $CFG->wwwroot . '/webservice/elediamcp/server.php',
            'authorization_servers' => $authorizationservers,
            'bearer_methods_supported' => ['header'],
            'resource_documentation' => $CFG->wwwroot . '/webservice/elediamcp/configuration.php',
            'scopes_supported' => service::supported_scopes(),
            'token_introspection_endpoint' => null,
        ];
    }

    /**
     * Send the document with its headers.
     *
     * @return void
     */
    public static function send(): void {
        header('Content-Type: application/json; charset=utf-8');
        $document = self::document();
        if ($document === null) {
            header('Cache-Control: no-store');
            http_response_code(404);
            echo json_encode(['error' => 'mcp_disabled']);
            return;
        }
        header('Cache-Control: public, max-age=300');
        echo json_encode($document, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }
}
