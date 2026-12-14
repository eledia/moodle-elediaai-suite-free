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

namespace webservice_elediamcp\form;

use moodleform;
use webservice_elediamcp\local\ai\response_budget;
use webservice_elediamcp\local\security;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/formslib.php');

/**
 * Plugin-owned configuration form for the MCP web service.
 *
 * @package     webservice_elediamcp
 * @copyright   2026 eLeDia GmbH, Berlin
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class configuration_form extends moodleform {
    /**
     * Form definition.
     */
    protected function definition(): void {
        $mform = $this->_form;
        $services = $this->_customdata['services'] ?? [];

        $mform->addElement('html', \html_writer::start_div('webservice-elediamcp-form'));
        $mform->addElement('html', \html_writer::tag(
            'h3',
            get_string('configuration_services_heading', 'webservice_elediamcp'),
            ['class' => 'webservice-elediamcp-card__title']
        ));
        $mform->addElement('html', \html_writer::start_tag('section', [
            'class' => 'webservice-elediamcp-card',
            'id' => 'admin-services',
        ]));
        $servicecount = max(4, min(12, count($services)));
        $serviceelement = $mform->addElement(
            'select',
            'services',
            get_string('setting_services', 'webservice_elediamcp'),
            $services,
            ['size' => $servicecount]
        );
        $serviceelement->setMultiple(true);
        $mform->addHelpButton('services', 'setting_services', 'webservice_elediamcp');
        $mform->addElement('static', 'services_desc', '', get_string('setting_services_desc', 'webservice_elediamcp'));

        $mform->addElement('html', \html_writer::span('', '', ['id' => 'admin-token_retention_days']));
        $mform->addElement(
            'text',
            'token_retention_days',
            get_string('setting_token_retention_days', 'webservice_elediamcp'),
            ['size' => 8]
        );
        $mform->setType('token_retention_days', PARAM_INT);
        $mform->addHelpButton('token_retention_days', 'setting_token_retention_days', 'webservice_elediamcp');
        $mform->addElement(
            'static',
            'token_retention_days_desc',
            '',
            get_string('setting_token_retention_days_desc', 'webservice_elediamcp')
        );
        $mform->addElement('html', \html_writer::end_tag('section'));

        $mform->addElement('html', \html_writer::tag(
            'h3',
            get_string('configuration_security_heading', 'webservice_elediamcp'),
            ['class' => 'webservice-elediamcp-card__title']
        ));
        $mform->addElement('html', \html_writer::start_tag('section', [
            'class' => 'webservice-elediamcp-card',
            'id' => 'admin-security',
        ]));
        $mform->addElement('html', \html_writer::span('', '', ['id' => 'admin-allowed_origins']));
        $mform->addElement(
            'textarea',
            'allowed_origins',
            get_string('setting_allowed_origins', 'webservice_elediamcp'),
            ['rows' => 5, 'cols' => 60]
        );
        $mform->setType('allowed_origins', PARAM_TEXT);
        $mform->addHelpButton('allowed_origins', 'setting_allowed_origins', 'webservice_elediamcp');
        $mform->addElement(
            'static',
            'allowed_origins_desc',
            '',
            get_string('setting_allowed_origins_desc', 'webservice_elediamcp')
        );

        $mform->addElement('html', \html_writer::span('', '', ['id' => 'admin-allow_token_in_query']));
        $mform->addElement(
            'advcheckbox',
            'allow_token_in_query',
            get_string('setting_allow_token_in_query', 'webservice_elediamcp'),
            get_string('setting_allow_token_in_query_desc', 'webservice_elediamcp'),
            null,
            [0, 1]
        );
        $mform->addHelpButton('allow_token_in_query', 'setting_allow_token_in_query', 'webservice_elediamcp');

        $mform->addElement('html', \html_writer::span('', '', ['id' => 'admin-enforce_mcp_service']));
        $mform->addElement(
            'advcheckbox',
            'enforce_mcp_service',
            get_string('setting_enforce_mcp_service', 'webservice_elediamcp'),
            get_string('setting_enforce_mcp_service_desc', 'webservice_elediamcp'),
            null,
            [0, 1]
        );
        $mform->addHelpButton('enforce_mcp_service', 'setting_enforce_mcp_service', 'webservice_elediamcp');

        $mform->addElement('html', \html_writer::span('', '', ['id' => 'admin-rate_limit_per_minute']));
        $mform->addElement(
            'text',
            'rate_limit_per_minute',
            get_string('setting_rate_limit_per_minute', 'webservice_elediamcp'),
            ['size' => 8]
        );
        $mform->setType('rate_limit_per_minute', PARAM_INT);
        $mform->addHelpButton('rate_limit_per_minute', 'setting_rate_limit_per_minute', 'webservice_elediamcp');
        $mform->addElement(
            'static',
            'rate_limit_per_minute_desc',
            '',
            get_string('setting_rate_limit_per_minute_desc', 'webservice_elediamcp')
        );

        $mform->addElement('html', \html_writer::span('', '', ['id' => 'admin-rate_limit_per_hour']));
        $mform->addElement(
            'text',
            'rate_limit_per_hour',
            get_string('setting_rate_limit_per_hour', 'webservice_elediamcp'),
            ['size' => 8]
        );
        $mform->setType('rate_limit_per_hour', PARAM_INT);
        $mform->addHelpButton('rate_limit_per_hour', 'setting_rate_limit_per_hour', 'webservice_elediamcp');
        $mform->addElement(
            'static',
            'rate_limit_per_hour_desc',
            '',
            get_string('setting_rate_limit_per_hour_desc', 'webservice_elediamcp')
        );

        $mform->addElement('html', \html_writer::span('', '', ['id' => 'admin-rate_limit_ip_with_token']));
        $mform->addElement(
            'advcheckbox',
            'rate_limit_ip_with_token',
            get_string('setting_rate_limit_ip_with_token', 'webservice_elediamcp'),
            get_string('setting_rate_limit_ip_with_token_desc', 'webservice_elediamcp'),
            null,
            [0, 1]
        );
        $mform->addHelpButton('rate_limit_ip_with_token', 'setting_rate_limit_ip_with_token', 'webservice_elediamcp');

        $mform->addElement('html', \html_writer::span('', '', ['id' => 'admin-max_request_size']));
        $mform->addElement(
            'text',
            'max_request_size',
            get_string('setting_max_request_size', 'webservice_elediamcp'),
            ['size' => 12]
        );
        $mform->setType('max_request_size', PARAM_INT);
        $mform->addHelpButton('max_request_size', 'setting_max_request_size', 'webservice_elediamcp');
        $mform->addElement(
            'static',
            'max_request_size_desc',
            '',
            get_string('setting_max_request_size_desc', 'webservice_elediamcp')
        );

        $mform->addElement('html', \html_writer::span('', '', ['id' => 'admin-response_max_chars']));
        $mform->addElement(
            'text',
            'response_max_chars',
            get_string('setting_response_max_chars', 'webservice_elediamcp'),
            ['size' => 8]
        );
        $mform->setType('response_max_chars', PARAM_INT);
        $mform->addHelpButton('response_max_chars', 'setting_response_max_chars', 'webservice_elediamcp');
        $mform->addElement(
            'static',
            'response_max_chars_desc',
            '',
            get_string('setting_response_max_chars_desc', 'webservice_elediamcp')
        );

        $mform->addElement('html', \html_writer::span('', '', ['id' => 'admin-emergency_disable']));
        $mform->addElement(
            'advcheckbox',
            'emergency_disable',
            get_string('setting_emergency_disable', 'webservice_elediamcp'),
            get_string('setting_emergency_disable_desc', 'webservice_elediamcp'),
            null,
            [0, 1]
        );
        $mform->addHelpButton('emergency_disable', 'setting_emergency_disable', 'webservice_elediamcp');
        $mform->addElement('html', \html_writer::end_tag('section'));

        $mform->addElement('html', \html_writer::tag(
            'h3',
            get_string('configuration_tools_heading', 'webservice_elediamcp'),
            ['class' => 'webservice-elediamcp-card__title']
        ));
        $mform->addElement('html', \html_writer::div(
            get_string('setting_expose_raw_functions_warning', 'webservice_elediamcp'),
            'webservice-elediamcp-section-warning alert alert-warning'
        ));
        $mform->addElement('html', \html_writer::start_tag('section', [
            'class' => 'webservice-elediamcp-card',
            'id' => 'admin-tools',
        ]));
        $mform->addElement('html', \html_writer::span('', '', ['id' => 'admin-expose_raw_functions']));
        $mform->addElement(
            'advcheckbox',
            'expose_raw_functions',
            get_string('setting_expose_raw_functions', 'webservice_elediamcp'),
            get_string('setting_expose_raw_functions_desc', 'webservice_elediamcp'),
            null,
            [0, 1]
        );
        $mform->addHelpButton('expose_raw_functions', 'setting_expose_raw_functions', 'webservice_elediamcp');

        $mform->addElement('html', \html_writer::span('', '', ['id' => 'admin-tools_page_size']));
        $mform->addElement(
            'text',
            'tools_page_size',
            get_string('setting_tools_page_size', 'webservice_elediamcp'),
            ['size' => 8]
        );
        $mform->setType('tools_page_size', PARAM_INT);
        $mform->addHelpButton('tools_page_size', 'setting_tools_page_size', 'webservice_elediamcp');
        $mform->addElement(
            'static',
            'tools_page_size_desc',
            '',
            get_string('setting_tools_page_size_desc', 'webservice_elediamcp')
        );

        $mform->addElement('html', \html_writer::end_tag('section'));

        $mform->addElement('html', \html_writer::tag(
            'h3',
            get_string('configuration_oauth_heading', 'webservice_elediamcp'),
            ['class' => 'webservice-elediamcp-card__title']
        ));
        $mform->addElement('html', \html_writer::div(
            get_string('setting_oauth_warning', 'webservice_elediamcp'),
            'webservice-elediamcp-section-warning alert alert-warning'
        ));
        $mform->addElement('html', \html_writer::start_tag('section', [
            'class' => 'webservice-elediamcp-card',
            'id' => 'admin-oauth',
        ]));

        $mform->addElement('html', \html_writer::span('', '', ['id' => 'admin-oauth_enabled']));
        $mform->addElement(
            'advcheckbox',
            'oauth_enabled',
            get_string('setting_oauth_enabled', 'webservice_elediamcp'),
            get_string('setting_oauth_enabled_desc', 'webservice_elediamcp'),
            null,
            [0, 1]
        );
        $mform->addHelpButton('oauth_enabled', 'setting_oauth_enabled', 'webservice_elediamcp');

        $mform->addElement('html', \html_writer::span('', '', ['id' => 'admin-oauth_allow_dynamic_registration']));
        $mform->addElement(
            'advcheckbox',
            'oauth_allow_dynamic_registration',
            get_string('setting_oauth_allow_dynamic_registration', 'webservice_elediamcp'),
            get_string('setting_oauth_allow_dynamic_registration_desc', 'webservice_elediamcp'),
            null,
            [0, 1]
        );
        $mform->addHelpButton(
            'oauth_allow_dynamic_registration',
            'setting_oauth_allow_dynamic_registration',
            'webservice_elediamcp'
        );
        $mform->disabledIf('oauth_allow_dynamic_registration', 'oauth_enabled', 'notchecked');

        $mform->addElement('html', \html_writer::span('', '', ['id' => 'admin-oauth_client_retention_days']));
        $mform->addElement(
            'text',
            'oauth_client_retention_days',
            get_string('setting_oauth_client_retention_days', 'webservice_elediamcp'),
            ['size' => 8]
        );
        $mform->setType('oauth_client_retention_days', PARAM_INT);
        $mform->addHelpButton('oauth_client_retention_days', 'setting_oauth_client_retention_days', 'webservice_elediamcp');
        $mform->addElement(
            'static',
            'oauth_client_retention_days_desc',
            '',
            get_string('setting_oauth_client_retention_days_desc', 'webservice_elediamcp')
        );

        $mform->addElement('html', \html_writer::span('', '', ['id' => 'admin-oauth_code_ttl']));
        $mform->addElement(
            'text',
            'oauth_code_ttl',
            get_string('setting_oauth_code_ttl', 'webservice_elediamcp'),
            ['size' => 8]
        );
        $mform->setType('oauth_code_ttl', PARAM_INT);
        $mform->addHelpButton('oauth_code_ttl', 'setting_oauth_code_ttl', 'webservice_elediamcp');
        $mform->addElement(
            'static',
            'oauth_code_ttl_desc',
            '',
            get_string('setting_oauth_code_ttl_desc', 'webservice_elediamcp')
        );

        $mform->addElement('html', \html_writer::span('', '', ['id' => 'admin-oauth_token_ttl']));
        $mform->addElement(
            'text',
            'oauth_token_ttl',
            get_string('setting_oauth_token_ttl', 'webservice_elediamcp'),
            ['size' => 8]
        );
        $mform->setType('oauth_token_ttl', PARAM_INT);
        $mform->addHelpButton('oauth_token_ttl', 'setting_oauth_token_ttl', 'webservice_elediamcp');
        $mform->addElement(
            'static',
            'oauth_token_ttl_desc',
            '',
            get_string('setting_oauth_token_ttl_desc', 'webservice_elediamcp')
        );

        $mform->addElement('html', \html_writer::span('', '', ['id' => 'admin-oauth_refresh_enabled']));
        $mform->addElement(
            'advcheckbox',
            'oauth_refresh_enabled',
            get_string('setting_oauth_refresh_enabled', 'webservice_elediamcp'),
            get_string('setting_oauth_refresh_enabled_desc', 'webservice_elediamcp'),
            null,
            [0, 1]
        );
        $mform->addHelpButton('oauth_refresh_enabled', 'setting_oauth_refresh_enabled', 'webservice_elediamcp');
        $mform->disabledIf('oauth_refresh_enabled', 'oauth_enabled', 'notchecked');

        $mform->addElement('html', \html_writer::span('', '', ['id' => 'admin-oauth_refresh_ttl']));
        $mform->addElement(
            'text',
            'oauth_refresh_ttl',
            get_string('setting_oauth_refresh_ttl', 'webservice_elediamcp'),
            ['size' => 8]
        );
        $mform->setType('oauth_refresh_ttl', PARAM_INT);
        $mform->addHelpButton('oauth_refresh_ttl', 'setting_oauth_refresh_ttl', 'webservice_elediamcp');
        $mform->disabledIf('oauth_refresh_ttl', 'oauth_refresh_enabled', 'notchecked');

        $mform->addElement('html', \html_writer::span('', '', ['id' => 'admin-oauth_refresh_grace']));
        $mform->addElement(
            'text',
            'oauth_refresh_grace',
            get_string('setting_oauth_refresh_grace', 'webservice_elediamcp'),
            ['size' => 8]
        );
        $mform->setType('oauth_refresh_grace', PARAM_INT);
        $mform->addHelpButton('oauth_refresh_grace', 'setting_oauth_refresh_grace', 'webservice_elediamcp');
        $mform->disabledIf('oauth_refresh_grace', 'oauth_refresh_enabled', 'notchecked');

        $mform->addElement('html', \html_writer::span('', '', ['id' => 'admin-questions_scope']));
        $mform->addElement(
            'select',
            'questions_scope',
            get_string('setting_questions_scope', 'webservice_elediamcp'),
            [
                security::QUESTIONS_SCOPE_COURSE_SHARED => get_string(
                    'setting_questions_scope_course_shared',
                    'webservice_elediamcp'
                ),
                security::QUESTIONS_SCOPE_ALL => get_string('setting_questions_scope_all_accessible', 'webservice_elediamcp'),
            ]
        );
        $mform->setType('questions_scope', PARAM_ALPHANUMEXT);
        $mform->setDefault('questions_scope', security::QUESTIONS_SCOPE_COURSE_SHARED);
        $mform->addHelpButton('questions_scope', 'setting_questions_scope', 'webservice_elediamcp');

        $mform->addElement(
            'advcheckbox',
            'help_language_fallback',
            get_string('setting_help_language_fallback', 'webservice_elediamcp'),
            get_string('setting_help_language_fallback_label', 'webservice_elediamcp')
        );
        $mform->setType('help_language_fallback', PARAM_BOOL);
        $mform->setDefault('help_language_fallback', 1);
        $mform->addHelpButton('help_language_fallback', 'setting_help_language_fallback', 'webservice_elediamcp');

        $this->add_action_buttons(true, get_string('savechanges'));
        $mform->addElement('html', \html_writer::end_tag('section'));
        $mform->addElement('html', \html_writer::end_div());
    }

    /**
     * Validate numeric limits.
     *
     * @param array $data Submitted data.
     * @param array $files Submitted files.
     * @return array<string, string>
     */
    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);
        foreach (
            ['token_retention_days', 'rate_limit_per_minute', 'rate_limit_per_hour',
                'max_request_size', 'tools_page_size', 'oauth_code_ttl', 'oauth_token_ttl',
                'oauth_client_retention_days', 'oauth_refresh_grace'] as $field
        ) {
            if ((int) ($data[$field] ?? 0) < 0) {
                $errors[$field] = get_string('configuration_error_nonnegative', 'webservice_elediamcp');
            }
        }
        $refreshttl = (int) ($data['oauth_refresh_ttl'] ?? 0);
        if ($refreshttl < HOURSECS || $refreshttl > 365 * DAYSECS) {
            $errors['oauth_refresh_ttl'] = get_string('configuration_error_range', 'webservice_elediamcp', (object) [
                'min' => HOURSECS,
                'max' => 365 * DAYSECS,
            ]);
        }
        if ((int) ($data['oauth_refresh_grace'] ?? 0) > 300) {
            $errors['oauth_refresh_grace'] = get_string('configuration_error_range', 'webservice_elediamcp', (object) [
                'min' => 0,
                'max' => 300,
            ]);
        }
        $maxchars = (int) ($data['response_max_chars'] ?? response_budget::DEFAULT_MAX_CHARS);
        if ($maxchars < response_budget::MIN_MAX_CHARS || $maxchars > response_budget::MAX_MAX_CHARS) {
            $errors['response_max_chars'] = get_string('configuration_error_range', 'webservice_elediamcp', (object) [
                'min' => response_budget::MIN_MAX_CHARS,
                'max' => response_budget::MAX_MAX_CHARS,
            ]);
        }
        $origins = preg_split('/\R+/', (string) ($data['allowed_origins'] ?? '')) ?: [];
        foreach ($origins as $origin) {
            $origin = trim($origin);
            if ($origin === '') {
                continue;
            }
            if ($origin === '*') {
                $errors['allowed_origins'] = get_string('configuration_error_wildcard_origin', 'webservice_elediamcp');
                break;
            }
            $parts = parse_url($origin);
            if (
                !is_array($parts) || empty($parts['scheme']) || empty($parts['host'])
                    || !in_array(strtolower((string) $parts['scheme']), ['http', 'https'], true)
            ) {
                $errors['allowed_origins'] = get_string('configuration_error_invalid_origin', 'webservice_elediamcp');
                break;
            }
        }
        return $errors;
    }
}
