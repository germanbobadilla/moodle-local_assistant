# AI Assistant

**AI Assistant** (`local_assistant`) is a Moodle local plugin that adds an AI chat for administrators,
managers and teachers, powered by the Claude API. Ask about courses, users,
grades and completion in plain language, or ask it to enrol, unenrol or create
users. It reads freely, and nothing changes until you click **Confirm**.

## Description

The assistant works through Moodle's own web service functions, so it can only
do what the person chatting is already allowed to do.

There are two ways to open it:

* **In a course**, from the course's **More** menu. Teachers get the course
  tools, limited to that course.
* **Site-wide**, from *Site administration > Plugins > Local plugins >
  Assistant*. Administrators and managers get every enabled tool, across all
  courses and users.

When the assistant wants to change something, it shows exactly what it will do
and waits. Click **Confirm** to run it, or cancel and nothing changes.

## Tools

Each built-in tool can be switched on or off in the settings.

| Tool | Scope | Changes data |
| --- | --- | --- |
| Course overview: sections and activities | Course | No |
| List participants | Course | No |
| Find users to enrol | Course | No |
| View a user's grades | Course | No |
| View course completion | Course | No |
| Enrol users | Course | Yes, with Confirm |
| Unenrol users | Course | Yes, with Confirm |
| Search courses | Site | No |
| Find a course by short name | Site | No |
| Find users by username, email or ID number | Site | No |
| Search users by name or email | Site | No |
| List a user's courses | Site | No |
| List course categories | Site | No |
| Course copy jobs (needs the Schedule Course Copy plugin) | Site | No |
| Create users | Site | Yes, with Confirm |
| Create courses (off by default) | Site | Yes, with Confirm |

You can add more under **Extra Moodle functions**: list any Moodle web service
function, one per line, and it becomes a tool for administrators and managers.
Functions that change data wait for Confirm too.

## Requirements

* Moodle 4.5 to 5.3.
* **Your own Claude API key.** The assistant uses Anthropic's Claude API, a paid
  third-party service. Each site brings its own key and pays Anthropic for its own
  use; nothing is shared with the plugin's author. Create a key at
  [console.anthropic.com](https://console.anthropic.com) (Settings > API keys).
  Every request is billed to that key.
* Outgoing HTTPS access from the Moodle server to `api.anthropic.com`.
* A manual enrolment method enabled in any course where you want the assistant
  to enrol or unenrol users.

## Installation

### Installing via uploaded ZIP file

1. Log in as an admin and go to *Site administration > Plugins > Install plugins*.
2. Upload the ZIP file, check the validation report and finish the installation.

### Installing manually

Put the contents of this repository in:

* `local/assistant` on Moodle 4.5 and 5.0;
* `public/local/assistant` on Moodle 5.1 and later.

Then log in as an admin to complete the upgrade, or run `php admin/cli/upgrade.php`.

### Setting it up

Open *Site administration > Plugins > Local plugins > AI Assistant settings* and
enter your Claude API key. Each user accepts Moodle's AI usage policy before their
first message; nothing is sent to Anthropic until they do.

### Trying it out

An API key with a few dollars of credit is enough to test the plugin. Choose
Claude Haiku 5.5 as the model to keep it cheapest, open a course's **More > AI
Assistant** and ask "Who is enrolled in this course?".

## Settings

| Setting | What it does | Default |
| --- | --- | --- |
| Claude API key | The key used for every request. | None |
| Model | Opus is the most capable, Sonnet costs about half, Haiku is the cheapest. | Claude Opus 5.5 |
| Effort | How hard the model thinks. Low is faster and cheaper. | Medium |
| Built-in tools | Which tools are available. | All except Create courses |
| Extra Moodle functions | More web service functions to offer as tools. | None |
| Daily limit per user | Claude API calls each user may make per day. One message can take several. 0 for no limit. | 100 |
| Keep chats for (days) | Chats and usage records older than this are deleted every night. 0 keeps them. | 30 |

## Capabilities

| Capability | Purpose | Default roles |
| --- | --- | --- |
| `local/assistant:use` | Use the assistant in a course. | Editing teacher, teacher, manager |
| `local/assistant:manage` | Use the site-wide tools, across all courses and users. | Manager |

Site administrators have both.

## Privacy and data sent to Anthropic

Each message sends Anthropic's Claude API the chat so far, including the Moodle
data the assistant looked up to answer it. Depending on the question, that can
include names, email addresses, enrolments, grades and completion. Anthropic's
handling of API data is described in its
[privacy policy](https://www.anthropic.com/legal/privacy). Check this against your
institution's data protection rules before enabling the plugin, and turn off the
tools you don't need.

Chats and usage records are stored in Moodle and deleted by a nightly task after
*Keep chats for*. The plugin implements Moodle's Privacy API, including the
external location for Anthropic.

## Testing from the command line

Talk to the assistant as a given user. Each call costs Claude API usage, like a
message on the chat page.

```bash
php public/local/assistant/cli/chat.php --user=admin --message="Who is enrolled in b2?"
php public/local/assistant/cli/chat.php --user=admin --chat=12 --decide=approve
```

Add `--course=ID` to chat in a course instead of site-wide.

## Status

Alpha (0.2.0). Expect changes between releases.

## Support

Report bugs and request features in the
[GitHub issue tracker](https://github.com/germanbobadilla/moodle-local_assistant/issues).

## License

Copyright 2026 German Bobadilla, MA.

Licensed under the [GNU GPL v3 or later](LICENSE).
