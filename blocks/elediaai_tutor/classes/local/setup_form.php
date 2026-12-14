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

namespace block_elediaai_tutor\local;

use local_elediaai_chatengine\local\knowledge_scope;

/**
 * The setup of one tutor instance on one page (task49, feat17.AC01–AC03).
 *
 * Above: name and picture, greeting, suggested questions, answer source and
 * answer style – what a teacher sets up in two minutes. Below: the collapsed
 * "Expert mode", a warning first, then every other value the administration
 * exposes for instances, in the order of {@see registry::groups()}. Both the
 * block's own configuration form and the instance page build their fields
 * here, so a value shows on both or on neither, and exactly once.
 *
 * What is offered is still decided by the administration alone
 * ({@see registry::is_exposed()}); persona fields only move on the page, their
 * values and exposure stay as they are (q13).
 *
 * @package     block_elediaai_tutor
 * @author      Christopher Reimann <christopher.reimann@eledia.de>
 * @copyright   2026 eLeDia GmbH, Berlin
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class setup_form {
    /** @var string[] Registry keys of the main area, in page order. */
    public const MAIN_KEYS = [
        'persona', 'avatar', 'welcomemessage', 'promptstarters', 'coursescope', 'answerstyle', 'allowstylechange',
    ];

    /** @var string Name of the header of the expert mode. */
    public const EXPERT_HEADER = 'expertmode';

    /**
     * Static-only.
     */
    private function __construct() {
    }

    /**
     * The registry keys of the main area the administration exposes, in page order.
     *
     * @return string[]
     */
    public static function main_keys(): array {
        return array_values(array_filter(self::MAIN_KEYS, static fn(string $key): bool => registry::is_exposed($key)));
    }

    /**
     * Every other exposed registry key, by group, in the order of the groups.
     *
     * @return array<string, string[]> Group id => registry keys; groups without one are left out.
     */
    public static function expert_keys(): array {
        $groups = [];
        foreach (registry::groups() as $group) {
            $keys = array_values(array_filter(
                registry::group_keys($group),
                static fn(string $key): bool => !in_array($key, self::MAIN_KEYS, true) && registry::is_exposed($key)
            ));
            if ($keys !== []) {
                $groups[$group] = $keys;
            }
        }
        return $groups;
    }

    /**
     * Add the fields of the setup to a form.
     *
     * @param \MoodleQuickForm $mform The form.
     * @param \stdClass $config The stored configuration of the instance.
     * @param int $courseid The course the instance chats in, 0 without one (decides the answer source).
     * @param string $toolslink HTML of the link to import and export, '' for none.
     * @return void
     */
    public static function define(\MoodleQuickForm $mform, \stdClass $config, int $courseid, string $toolslink = ''): void {
        formhelper::register_colour_element();

        foreach (self::MAIN_KEYS as $key) {
            if ($key === 'coursescope') {
                // The answer source opens the part about what the tutor may
                // answer from, whether or not the knowledge base is exposed.
                self::add_answer_source($mform, $config, $courseid);
            }
            if ($key === 'promptstarters' && registry::is_exposed($key)) {
                self::add_starter_fields($mform, $config);
            } else if (registry::is_exposed($key)) {
                self::add_field($mform, $key, $config);
            }
        }

        $mform->addElement('header', self::EXPERT_HEADER, get_string('expertmode', 'block_elediaai_tutor'));
        $mform->setExpanded(self::EXPERT_HEADER, false);
        $mform->addElement(
            'static',
            'expertmode_warning',
            '',
            \html_writer::div(get_string('expertmode_warning', 'block_elediaai_tutor'), 'alert alert-warning mb-0')
        );

        // The block itself: no registry key, always there.
        self::add_group_heading($mform, get_string('expertmode_block', 'block_elediaai_tutor'));
        $mform->addElement('text', 'config_title', get_string('config_title', 'block_elediaai_tutor'));
        $mform->setType('config_title', PARAM_TEXT);
        $mform->setDefault('config_title', get_string('pluginname', 'block_elediaai_tutor'));
        $mform->addElement(
            'selectyesno',
            'config_passcoursecontext',
            get_string('config_passcoursecontext', 'block_elediaai_tutor')
        );
        $mform->setDefault('config_passcoursecontext', 1);
        $mform->addHelpButton('config_passcoursecontext', 'config_passcoursecontext', 'block_elediaai_tutor');
        $mform->addElement('text', 'config_dailylimit', get_string('config_dailylimit', 'block_elediaai_tutor'));
        $mform->setType('config_dailylimit', PARAM_INT);
        $mform->setDefault('config_dailylimit', -1);
        $mform->addHelpButton('config_dailylimit', 'config_dailylimit', 'block_elediaai_tutor');
        if ($toolslink !== '') {
            $mform->addElement('static', 'instance_tools', '', $toolslink);
        }

        $expert = self::expert_keys();
        foreach (registry::groups() as $group) {
            // Icon and intent of the suggested questions stay where the
            // questions were: in the conversation group.
            $starters = $group === registry::get('promptstarters')['group'] && registry::is_exposed('promptstarters');
            if (empty($expert[$group]) && !$starters) {
                continue;
            }
            self::add_group_heading($mform, get_string('reggroup_' . $group, 'block_elediaai_tutor'));
            foreach ($expert[$group] ?? [] as $key) {
                self::add_field($mform, $key, $config);
            }
            if ($starters) {
                self::add_starter_expert_fields($mform);
            }
        }
    }

    /**
     * Fill the fields of the suggested questions from the stored lines (task50).
     *
     * @param \stdClass $defaults Form defaults (changed).
     * @param \stdClass $config The stored configuration.
     * @return void
     */
    public static function starter_defaults(\stdClass $defaults, \stdClass $config): void {
        $split = starters::split((string) ($config->promptstarters ?? ''));
        for ($i = 0; $i < starters::SLOTS; $i++) {
            $item = $split['items'][$i] ?? null;
            $defaults->{'starterlabel_' . $i} = $item['label'] ?? '';
            $defaults->{'starterprompt_' . $i} = $item['prompt'] ?? '';
            $defaults->{'startericon_' . $i} = $item['icon'] ?? '';
            $defaults->{'starterintent_' . $i} = ($item['intent'] ?? '') === '' ? 'auto' : $item['intent'];
        }
        $defaults->startersrest = $split['rest'];
    }

    /**
     * Join the fields of the suggested questions into `config_promptstarters` (task50).
     *
     * Nothing changed: the stored lines come back as they are, byte for byte.
     * Otherwise unchanged questions keep their line and the rest is written
     * anew ({@see starters::serialise()}).
     *
     * @param \stdClass $data Submitted data (changed).
     * @param \stdClass $config The stored configuration.
     * @return void
     */
    public static function collect_starters(\stdClass $data, \stdClass $config): void {
        if (!property_exists($data, 'starterlabel_0')) {
            return;
        }
        $original = (string) ($config->promptstarters ?? '');
        $split = starters::split($original);
        $items = [];
        for ($i = 0; $i < starters::SLOTS; $i++) {
            $item = [
                'icon' => trim((string) ($data->{'startericon_' . $i} ?? '')),
                'intent' => (string) ($data->{'starterintent_' . $i} ?? ''),
                'label' => trim((string) ($data->{'starterlabel_' . $i} ?? '')),
                'prompt' => trim((string) ($data->{'starterprompt_' . $i} ?? '')),
                'raw' => $split['items'][$i]['raw'] ?? '',
            ];
            if ($item['label'] !== '' || $item['prompt'] !== '') {
                $items[] = $item;
            }
            unset(
                $data->{'startericon_' . $i},
                $data->{'starterintent_' . $i},
                $data->{'starterlabel_' . $i},
                $data->{'starterprompt_' . $i}
            );
        }
        $rest = (string) ($data->startersrest ?? '');
        unset($data->startersrest);

        $unchanged = count($items) === count($split['items'])
            && trim(str_replace("\r", '', $rest)) === trim(str_replace("\r", '', $split['rest']));
        foreach ($items as $i => $item) {
            $unchanged = $unchanged && starters::same($item, $split['items'][$i]);
        }
        $data->config_promptstarters = $unchanged ? $original : starters::serialise($items, $rest);
    }

    /**
     * Check the fields of the suggested questions (task50).
     *
     * A label cannot hold "|" – it would split the line –, a question needs a
     * label, and an icon is a name like "fa-lightbulb".
     *
     * @param array $data Submitted values.
     * @return array<string,string> Errors keyed by field name.
     */
    public static function validate_starters(array $data): array {
        $errors = [];
        for ($i = 0; $i < starters::SLOTS; $i++) {
            if (!array_key_exists('starterlabel_' . $i, $data)) {
                break;
            }
            $label = trim((string) $data['starterlabel_' . $i]);
            $prompt = trim((string) ($data['starterprompt_' . $i] ?? ''));
            $icon = trim((string) ($data['startericon_' . $i] ?? ''));
            if (str_contains($label, '|')) {
                $errors['starterlabel_' . $i] = get_string('error_starter_pipe', 'block_elediaai_tutor');
            } else if ($label === '' && $prompt !== '') {
                $errors['starterlabel_' . $i] = get_string('error_starter_nolabel', 'block_elediaai_tutor');
            }
            if ($icon !== '' && !preg_match(starters::ICON_PATTERN, $icon)) {
                $errors['startericon_' . $i] = get_string('error_starter_icon', 'block_elediaai_tutor');
            }
        }
        return $errors;
    }

    /**
     * Label and question of each suggested question, on the page (task50).
     *
     * @param \MoodleQuickForm $mform The form.
     * @param \stdClass $config The stored configuration.
     * @return void
     */
    private static function add_starter_fields(\MoodleQuickForm $mform, \stdClass $config): void {
        $intro = get_string('starters_intro', 'block_elediaai_tutor');
        if (!starters::splittable((string) ($config->promptstarters ?? ''))) {
            $intro .= ' ' . get_string('starters_unsplit', 'block_elediaai_tutor');
        }
        $mform->addElement('static', 'starters_intro', get_string('reg_promptstarters', 'block_elediaai_tutor'), $intro);
        for ($i = 0; $i < starters::SLOTS; $i++) {
            $mform->addElement('text', 'starterlabel_' . $i, get_string('starter_label', 'block_elediaai_tutor', $i + 1));
            // Cleaned with the whole list in registry::sanitise(), like the old text area.
            $mform->setType('starterlabel_' . $i, PARAM_RAW);
            $mform->addElement('text', 'starterprompt_' . $i, get_string('starter_prompt', 'block_elediaai_tutor', $i + 1));
            $mform->setType('starterprompt_' . $i, PARAM_RAW);
        }
    }

    /**
     * Icon and intent of each suggested question, and the lines beyond six (task50).
     *
     * @param \MoodleQuickForm $mform The form.
     * @return void
     */
    private static function add_starter_expert_fields(\MoodleQuickForm $mform): void {
        $intents = [];
        foreach (starters::INTENTS as $intent) {
            $intents[$intent] = get_string('starter_intent_' . $intent, 'block_elediaai_tutor');
        }
        // The tutor decides first, then the two that narrow it.
        $intents = ['auto' => $intents['auto']] + $intents;
        for ($i = 0; $i < starters::SLOTS; $i++) {
            $mform->addElement('text', 'startericon_' . $i, get_string('starter_icon', 'block_elediaai_tutor', $i + 1));
            $mform->setType('startericon_' . $i, PARAM_RAW);
            $label = get_string('starter_intent', 'block_elediaai_tutor', $i + 1);
            $mform->addElement('select', 'starterintent_' . $i, $label, $intents);
            $mform->setDefault('starterintent_' . $i, 'auto');
        }
        $label = get_string('starters_rest', 'block_elediaai_tutor');
        $mform->addElement('textarea', 'startersrest', $label, ['rows' => 3, 'cols' => 50]);
        $mform->setType('startersrest', PARAM_RAW);
        $mform->addHelpButton('startersrest', 'config_promptstarters', 'block_elediaai_tutor');
    }

    /**
     * Turn submitted form data into the configuration to store.
     *
     * Only exposed keys are touched; an empty value removes the key, so the
     * instance follows the site again. Files are saved by the page, not here.
     *
     * @param \stdClass $config The stored configuration (changed and returned).
     * @param \stdClass $data The submitted form data (`config_<key>`).
     * @return \stdClass The configuration to store.
     */
    public static function apply(\stdClass $config, \stdClass $data): \stdClass {
        $config->title = trim((string) ($data->config_title ?? ''));
        $config->passcoursecontext = (int) ($data->config_passcoursecontext ?? 1);
        $config->dailylimit = (int) ($data->config_dailylimit ?? -1);
        if (isset($data->config_ragmode)) {
            $config->ragmode = (string) $data->config_ragmode;
        }

        foreach (registry::instanceable_keys() as $key) {
            if (!registry::is_exposed($key) || (registry::get($key)['type'] ?? '') === 'file') {
                continue;
            }
            $field = 'config_' . $key;
            if (!property_exists($data, $field)) {
                continue;
            }
            $value = $data->$field;
            $clean = ($value === '' || $value === null) ? null : registry::sanitise($key, $value);
            if ($clean === null || $clean === '') {
                unset($config->$key);
            } else {
                $config->$key = $clean;
            }
        }
        return $config;
    }

    /**
     * A heading for a part of the expert mode.
     *
     * @param \MoodleQuickForm $mform The form.
     * @param string $text The heading.
     * @return void
     */
    private static function add_group_heading(\MoodleQuickForm $mform, string $text): void {
        $mform->addElement('html', \html_writer::tag('h4', s($text), ['class' => 'h5 mt-4 mb-3']));
    }

    /**
     * The answer source: course material or the language model alone.
     *
     * Offered as a choice only where it is one: answers from the language
     * model allowed site-wide and something to ground on. Grounded answers
     * call back into Moodle and need the MCP connector; without it the
     * reason is shown instead.
     *
     * @param \MoodleQuickForm $mform The form.
     * @param \stdClass $config The stored configuration.
     * @param int $courseid The course the instance chats in, 0 without one.
     * @return void
     */
    private static function add_answer_source(\MoodleQuickForm $mform, \stdClass $config, int $courseid): void {
        // With the saved knowledge base: a course without material of its own
        // still grounds when the knowledge base names an indexed one (#171).
        $grounding = chat_mode::ingestion_available(
            $courseid,
            (string) registry::effective('coursescope', (array) $config)
        );
        $llmallowed = chat_mode::is_llm_allowed();
        $connector = \local_elediaai_chatengine\local\token_provider::is_connector_available();
        $label = get_string('config_ragmode', 'block_elediaai_tutor');
        if ($grounding && !$connector) {
            $mform->addElement('static', 'ragmode_note', $label, get_string('error_connector_missing', 'block_elediaai_tutor'));
        } else if ($llmallowed && $grounding) {
            $mform->addElement('select', 'config_ragmode', $label, [
                chat_mode::MODE_GROUNDED => get_string('ragmode_grounded', 'block_elediaai_tutor'),
                chat_mode::MODE_LLMONLY => get_string('ragmode_llmonly', 'block_elediaai_tutor'),
            ]);
            $mform->setDefault('config_ragmode', chat_mode::MODE_GROUNDED);
            $mform->addHelpButton('config_ragmode', 'config_ragmode', 'block_elediaai_tutor');
        } else if (!$grounding) {
            $mform->addElement(
                'static',
                'ragmode_note',
                $label,
                $llmallowed
                    ? get_string('config_ragmode_nokb', 'block_elediaai_tutor')
                    : get_string('llmonly_unavailable', 'block_elediaai_tutor')
            );
        }
    }

    /**
     * One field for a registry key. Empty always means "follow the site": selects
     * gain a leading "use site" option and checkboxes become a tri-state select.
     *
     * @param \MoodleQuickForm $mform The form.
     * @param string $key Registry key.
     * @param \stdClass $config The stored configuration.
     * @return void
     */
    private static function add_field(\MoodleQuickForm $mform, string $key, \stdClass $config): void {
        $entry = registry::get($key);
        $field = 'config_' . $key;
        $label = get_string_manager()->string_exists('reg_' . $key, 'block_elediaai_tutor')
            ? get_string('reg_' . $key, 'block_elediaai_tutor')
            : (string) ($entry['token'] ?? $key);
        $usesite = get_string('config_usesite', 'block_elediaai_tutor');

        switch ($entry['type']) {
            case 'file':
                $mform->addElement('filemanager', $field, $label, null, [
                    'maxfiles' => 1,
                    'subdirs' => 0,
                    'accepted_types' => ['.png', '.jpg', '.jpeg', '.svg', '.webp', '.gif'],
                ]);
                break;
            case 'colour':
                $mform->addElement('eatcolour', $field, $label);
                $mform->setType($field, PARAM_TEXT);
                break;
            case 'textarea':
                $mform->addElement('textarea', $field, $label, ['rows' => 3, 'cols' => 50]);
                // Cleaned in registry::sanitise(); PARAM_TEXT left script bodies behind.
                $mform->setType($field, PARAM_RAW);
                break;
            case 'select':
                $options = ['' => $usesite];
                foreach ($entry['options'] as $value => $optkey) {
                    $options[$value] = get_string($optkey, 'block_elediaai_tutor');
                }
                $mform->addElement('select', $field, $label, $options);
                $mform->setDefault($field, '');
                break;
            case 'checkbox':
                $mform->addElement('select', $field, $label, ['' => $usesite, '1' => get_string('yes'), '0' => get_string('no')]);
                $mform->setDefault($field, '');
                break;
            case 'coursescope':
                // No "use site" entry: an empty selection *is* "use site" here,
                // because a multiple select has no third state.
                $stored = (string) ($config->$key ?? '');
                $mform->addElement('autocomplete', $field, $label, knowledge_scope::options($stored), ['multiple' => true]);
                $summary = knowledge_scope::index_summary(knowledge_scope::parse($stored));
                if ($summary !== null) {
                    $mform->addElement('static', $field . 'summary', '', $summary);
                }
                break;
            default:
                // Cssvalue / font / text. Tokens with friendly named options
                // become a dropdown (no raw CSS); plain text stays a text box.
                if (!empty($entry['choices'])) {
                    $current = isset($config->$key) ? (string) $config->$key : null;
                    $mform->addElement('select', $field, $label, registry::choice_select_options($key, $usesite, $current));
                    $mform->setDefault($field, '');
                } else {
                    $mform->addElement('text', $field, $label);
                    $mform->setType($field, PARAM_TEXT);
                }
                break;
        }

        formhelper::add_registry_help($mform, $field, $key, $entry);
    }
}
