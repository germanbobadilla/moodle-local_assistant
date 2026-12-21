# Changelog

All notable changes to this plugin are documented here.

## 0.2.0 - 2026-12-21

* Renamed to AI Assistant, so it is clear the plugin uses an AI service.
* Users accept Moodle's AI usage policy before their first message. Nothing is
  sent to Anthropic until they do, and the server checks it on every request.
* The JavaScript is now minified, with a source map.
* README: what is sent to Anthropic, that each site uses its own paid Claude API
  key, installation from a ZIP file, and how to try the plugin.
* Code style fixes.

## 0.1.0 - 2026-11-05

* First release: an AI chat for administrators, managers and teachers, using the
  Claude API, site-wide and in each course's More menu.
* Built-in tools for courses, users, grades, completion and course copy jobs.
* Tools that change data wait for a Confirm click.
* Extra Moodle web service functions can be added as tools.
* Settings for the API key, model, effort, enabled tools, daily limit and how
  long chats are kept.
