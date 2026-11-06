# Assistant

**Assistant** is a Moodle local plugin that adds an AI chat for administrators,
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
* An Anthropic API key from [console.anthropic.com](https://console.anthropic.com).
  Every request is billed to that key.
* Outgoing HTTPS access from the Moodle server to the Claude API.
* A manual enrolment method enabled in any course where you want the assistant
  to enrol or unenrol users.

## Installation

1. Copy this folder to `local/assistant` in your Moodle code. On Moodle 5.1 and
   later that is `public/local/assistant`.
2. Log in as an administrator and complete the upgrade, or run
   `php admin/cli/upgrade.php`.
3. Open *Site administration > Plugins > Local plugins > Assistant settings* and
   enter your API key.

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

## Privacy

Messages, and the Moodle data the assistant looks up to answer them, are sent to
Anthropic's Claude API. That can include names, email addresses and grades, so
check this against your institution's data protection rules before enabling the
plugin.

Chats and usage records are stored in Moodle and deleted by a nightly task after
the retention period. The plugin implements Moodle's Privacy API.

## Testing from the command line

Talk to the assistant as a given user. Each call costs Claude API usage, like a
message on the chat page.

```bash
php local/assistant/cli/chat.php --user=admin --message="Who is enrolled in b2?"
php local/assistant/cli/chat.php --user=admin --chat=12 --decide=approve
```

Add `--course=ID` to chat in a course instead of site-wide.

## Status

Alpha (0.1.0). Expect changes between releases.

## License

Copyright 2026 German Bobadilla, MA.

Licensed under the [GNU GPL v3 or later](LICENSE).
