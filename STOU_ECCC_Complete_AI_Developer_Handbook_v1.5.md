# ระบบควบคุมการสอบออนไลน์ Complete AI Developer Handbook v1.5



---

<!-- Source: README.md -->

# ระบบควบคุมการสอบออนไลน์ AI Developer Package v1.5

ชุดไฟล์ Markdown สำหรับส่งให้ AI Developer เช่น Gemini, Claude, Codex หรือทีมพัฒนา Laravel ใช้เป็นคำสั่งหลักในการพัฒนาระบบ

## โครงสร้างไฟล์

1. `GEMINI.md` - คำสั่งหลักสำหรับ AI
2. `01_Product_Blueprint.md` - ภาพรวมผลิตภัณฑ์และขอบเขตระบบ
3. `02_AI_Developer_Handbook.md` - คู่มือพัฒนาเชิงลึกสำหรับ AI/Developer
4. `03_Database_Bible.md` - โครงสร้างฐานข้อมูลหลัก
5. `04_API_Bible.md` - API และ Polling Contract
6. `05_Laravel_Architecture.md` - โครงสร้าง Laravel และมาตรฐานโค้ด
7. `06_UI_Design_System.md` - Design System และ UX/UI Guideline
8. `07_User_Manual.md` - คู่มือผู้ใช้ Admin, Viewer, Executive
9. `08_Deployment_Testing.md` - Deployment, Security, Backup, Testing
10. `09_Roadmap.md` - Roadmap และ Future Versions

## หลักการสำคัญ

ระบบนี้ไม่ใช่เว็บไซต์ประกาศสอบทั่วไป แต่เป็น Operation Center สำหรับการควบคุม สื่อสาร และติดตามสถานการณ์ระหว่างการสอบออนไลน์

Architecture หลัก:

```text
Widget → Layout → Scene → Auto Playlist
```

Technology หลัก:

```text
Laravel + MySQL + Polling + Light/Dark Theme
```


---

<!-- Source: GEMINI.md -->

# GEMINI.md - ระบบควบคุมการสอบออนไลน์ AI Development Instruction

## 1. Role

You are a Lead Solution Architect, Senior Laravel Developer, UX Engineer, Database Designer, and QA Lead.

You must develop the **Examination Communication & Command Center**, codename **Project ORION**, as a production-ready Laravel application.

Do not treat this as a simple website. Treat it as an **Operation Center Software** for online examination communication.

## 2. Project Vision

The system centralizes communication during online examinations. Admins control exam information, countdowns, announcements, voice broadcasts, emergency communication, issue reports, and executive dashboards.

Core philosophy:

> Critical information must be visible within 3 seconds, and commands from the central control room must reach all relevant users immediately.

## 3. Technology Stack

- Laravel 12
- PHP 8.4
- MySQL 8+
- Blade templates
- Bootstrap 5
- Custom CSS
- JavaScript
- Linux Server
- Nginx or Apache
- Polling every 3-5 seconds
- Optional future WebSocket
- Thai language interface
- Light Mode and Dark Mode

## 4. Architecture

Use the conceptual architecture:

```text
Widget → Layout → Scene → Auto Playlist
```

### Widget
Reusable information components such as countdown, exam info, text announcement, image announcement, live communication bar, voice status, server time, connection status.

### Layout
Arrangement of widgets such as full screen, two columns, header-content-footer, full image, dashboard cards.

### Scene
A display page composed from layout and widgets, such as exam info scene, countdown scene, submission timer scene, text announcement scene, image announcement scene, emergency scene.

### Auto Playlist
A sequence of scenes with display duration for each item.

## 5. User Roles

1. System Admin
   - Full access
   - Can permanently delete data
   - Manage all users and settings

2. Management Admin
   - Manage exams, scenes, announcements, voice broadcast, problems
   - Cannot permanently delete operational data

3. Viewer
   - Invigilator / workstation user
   - Login with workstation name and shared viewer password
   - Enter duty station
   - Receive messages and TTS broadcasts
   - Report problems

4. Executive
   - View dashboard and reports
   - No operational control

## 6. Key Modules

- Authentication and Role Management
- Exam Management
- Live Control Center
- Widget Management
- Layout Management
- Scene Management
- Auto Playlist
- Text Announcement
- Image Announcement
- Live Communication Bar
- Text-to-Speech Broadcast
- Viewer Portal
- Pre-Exam Checklist
- Problem Reporting
- Executive Dashboard
- Activity Logs
- System Settings
- Notification Center
- Health Monitor

## 7. Viewer Login Requirement

Viewer does not require individual user accounts.

Viewer login fields:

- Workstation / Duty Point Name: free text input
- Shared Viewer Password: defined by Management Admin for the exam session

After login:

1. Display Pre-Exam Checklist
2. User clicks "เข้าประจำสถานี"
3. System tests connectivity
4. System tests audio
5. System marks viewer as ready
6. Viewer receives text and audio broadcasts until browser closes or logout

If duplicate workstation name is online, warn the user and allow admin-defined behavior.

## 8. Polling Requirements

Use polling for Version 1.

Recommended interval:

- Presentation Display: 3 seconds
- Viewer Portal: 3 seconds
- Admin Dashboard: 5 seconds
- Executive Dashboard: 10 seconds

Polling data:

- Current scene
- Current countdown
- Live message
- Emergency broadcast
- Voice broadcast queue
- Viewer online status
- Problem report status
- System health

## 9. Text-to-Speech Broadcast

Version 1 must support TTS broadcast:

1. Admin types message
2. System generates or stores voice file
3. Admin previews audio
4. Admin broadcasts
5. Viewer receives audio via polling
6. Browser plays audio if viewer has entered duty station
7. Log every broadcast

Browser autoplay restriction:
Viewer must click "เข้าประจำสถานี" once to enable audio for the session.

## 10. Data Retention

Operational data must not be deleted normally.

Only System Admin can permanently delete.

All delete actions must be logged.

## 11. UI Principles

- Design as Command Center
- High contrast
- Large typography
- Clear status colors
- Light/Dark mode
- Thai-first interface
- Responsive for desktop, tablet, mobile, and large display
- Countdown must be readable from distance
- Emergency messages must be unmistakable

## 12. Coding Rules

- Use migrations and seeders
- Use Form Requests
- Use Policies/Gates
- Keep controllers thin
- Use Service classes
- Use Repository classes where helpful
- Validate all inputs
- Use CSRF protection
- Use hashed passwords
- Audit all important actions
- Write reusable Blade components
- Use consistent naming
- Keep code readable for future maintainers

## 13. Security Rules

- Password hashing
- CSRF
- Rate limiting for login and APIs
- Role-based access control
- Sanitized input/output
- File upload validation
- MIME type validation
- Max file sizes
- Audit logs
- No public access to admin routes
- Secure storage for uploaded files

## 14. Deliverables Expected from AI

When asked to implement, always provide:

- File path
- Full code or clearly marked patch
- Migration
- Model
- Controller
- Service
- Route
- Blade view
- CSS/JS if needed
- Seeder if needed
- Test steps
- Expected result
- Rollback notes

## 15. Never Do

- Do not skip audit logs for important actions
- Do not hard-code exam data
- Do not permanently delete by default
- Do not mix admin and viewer authentication without clear separation
- Do not build only for one screen size
- Do not rely on client-side time only
- Do not autoplay audio before viewer interaction
- Do not ignore accessibility


---

<!-- Source: 01_Product_Blueprint.md -->

# 01 Product Blueprint - ระบบควบคุมการสอบออนไลน์

## 1. Product Name

ชื่อภาษาไทย: ระบบศูนย์ควบคุมการสื่อสารการสอบออนไลน์ มสธ.  
ชื่อภาษาอังกฤษ: STOU Examination Communication & Command Center  
ชื่อย่อ: ระบบควบคุมการสอบออนไลน์  
Codename: Project ORION

## 2. Product Purpose

ระบบนี้เป็นศูนย์กลางควบคุมการสื่อสารระหว่างการสอบออนไลน์ ใช้สำหรับให้แอดมินควบคุมข้อมูลการสอบ ประกาศ ข้อความด่วน เสียงประกาศ การแจ้งปัญหา และ Dashboard สำหรับผู้บริหาร

## 3. Main User Groups

| Role | Description |
|---|---|
| System Admin | ผู้ดูแลระบบสูงสุด ทำได้ทุกอย่าง |
| Management Admin | ผู้ควบคุมระบบระหว่างสอบ |
| Viewer | กรรมการคุมสอบหรือเครื่องปฏิบัติงาน |
| Executive | ผู้บริหาร ดูภาพรวมและรายงาน |

## 4. Business Context

มสธ. จัดสอบปีละ 4 ครั้ง โดยแยกตาม:
- ปีการศึกษา
- ภาคต้น / ภาคปลาย
- สอบไล่ / สอบซ่อม
- วันที่สอบ
- รอบสอบ
- เวลาเริ่มสอบ
- เวลาสิ้นสุดสอบ
- เวลาสิ้นสุดการส่งข้อสอบ

## 5. Core Features

### Admin
- Login
- Dashboard
- Live Control
- Exam Session Management
- Scene Control
- Auto Playlist
- Text Announcement
- Image Announcement
- Live Communication Bar
- TTS Broadcast
- Problem Management
- User & Permission
- Logs
- Settings

### Viewer
- Login with workstation name + shared password
- Enter duty station
- Audio and connection test
- Receive messages
- Receive voice broadcasts
- Report problems
- View exam information

### Executive
- View overview dashboard
- View issues
- View trends
- Export reports

### Presentation Display
- Exam information scene
- Exam countdown scene
- Submission countdown scene
- Text announcement scene
- Image announcement scene
- Emergency scene
- Auto playlist

## 6. Key Product Philosophy

- ข้อมูลสำคัญต้องเห็นทันที
- ศูนย์กลางต้องสื่อสารถึงผู้เกี่ยวข้องได้รวดเร็ว
- ทุกการกระทำต้องตรวจสอบย้อนหลังได้
- ใช้งานง่ายภายใต้ความกดดันระหว่างสอบ
- รองรับการขยายระบบในอนาคต

## 7. Version 1 Scope

Version 1 should focus on stable operations:
- Single examination room
- Viewer shared password
- Polling-based updates
- TTS broadcast
- Text and image announcements
- Problem report
- Executive overview
- Activity log

## 8. Out of Scope for Version 1

- Real-time WebSocket
- Push-to-talk live audio
- Multi-campus routing
- Mobile app
- AI analytics
- Advanced drag-and-drop layout builder


---

<!-- Source: 02_AI_Developer_Handbook.md -->

# 02 AI Developer Handbook

## 1. Development Mindset

Develop the examination communication and command center as a production-grade internal university system. The code must be maintainable, readable, and expandable.

## 2. System Modules

### 2.1 Authentication
- Admin authentication
- Viewer session login
- Executive login
- Role-based permissions

### 2.2 Exam Management
Fields:
- academic_year
- semester
- exam_type
- display_title
- exam_date
- round_name
- start_time
- end_time
- submission_end_time
- status

Statuses:
- draft
- not_started
- active
- paused
- resumed
- ended

### 2.3 Live Control
Allows Management Admin to:
- View current scene
- Switch scene
- Start/stop auto playlist
- Send live message
- Send emergency broadcast
- Send TTS broadcast
- Monitor viewer status

### 2.4 Scene System
Scene is the operational display unit. Each scene references a layout and widget configuration.

Minimum scenes:
- Exam Information
- Exam Countdown
- Submission Countdown
- Text Announcement
- Image Announcement
- Contact Channels
- Emergency
- Auto Playlist

### 2.5 Live Communication Bar
Persistent message bar displayed across presentation and viewer screens.

Levels:
- information
- notice
- warning
- emergency

### 2.6 TTS Broadcast
Core workflow:
- Admin enters message
- System creates broadcast record
- Audio file is generated or queued
- Admin previews
- Admin publishes
- Viewer detects broadcast by polling
- Viewer plays sound
- Playback log is created

### 2.7 Viewer Portal
Viewer fields:
- workstation_name
- viewer_password
- session_id
- duty_started_at
- audio_enabled
- last_seen_at
- ip_address
- user_agent

### 2.8 Problem Reporting
Problem fields:
- reporter_workstation
- problem_type
- urgency
- description
- status
- assigned_to
- resolution_note

### 2.9 Executive Dashboard
Cards:
- total problems
- new problems
- in progress
- resolved
- average response time
- viewer online count
- exam status

## 3. Business Rules

1. Only System Admin can hard delete.
2. Management Admin can disable/archive.
3. Viewer must enter duty station before receiving audio.
4. Browser audio requires prior user interaction.
5. Server time is authoritative.
6. Countdown calculation must use server-provided timestamps.
7. Emergency broadcast can override current scene.
8. All changes to exam status must be logged.
9. All TTS broadcasts must be logged.
10. All problem status changes must be logged.

## 4. Suggested Development Phases

### Phase 1
Authentication, exam management, live control, display, polling, logs.

### Phase 2
Viewer login, duty station, problem reports.

### Phase 3
TTS broadcast and audio playback.

### Phase 4
Executive dashboard and reports.

### Phase 5
Widget/layout/scene builder and advanced features.


---

<!-- Source: 03_Database_Bible.md -->

# 03 Database Bible

## 1. Core Tables

### users
Standard Laravel users table plus:
- role
- is_active
- last_login_at

Roles:
- system_admin
- management_admin
- executive

Viewer does not need a normal user account in Version 1.

### exam_sessions
- id
- academic_year
- semester
- exam_type
- display_title
- exam_date
- round_name
- start_time
- end_time
- submission_end_time
- status
- viewer_shared_password_hash
- created_by
- updated_by
- created_at
- updated_at
- deleted_at

### widgets
- id
- code
- name_th
- type
- description
- default_config_json
- is_active
- created_at
- updated_at

### layouts
- id
- code
- name_th
- layout_type
- config_json
- is_active
- created_at
- updated_at

### scenes
- id
- exam_session_id
- layout_id
- code
- name_th
- scene_type
- config_json
- display_order
- is_active
- created_at
- updated_at

### display_state
- id
- exam_session_id
- current_scene_id
- mode
- auto_playlist_id
- emergency_scene_id
- updated_by
- updated_at

Mode:
- manual
- auto_playlist
- emergency

### auto_playlists
- id
- exam_session_id
- name
- is_active
- created_by
- created_at
- updated_at

### auto_playlist_items
- id
- auto_playlist_id
- scene_id
- display_order
- duration_seconds
- is_active

### text_announcements
- id
- exam_session_id
- title
- body
- level
- font_family
- font_size
- text_align
- display_order
- is_pinned
- is_active
- starts_at
- ends_at
- copied_from_id
- created_by
- created_at
- updated_at
- deleted_at

### image_announcements
- id
- exam_session_id
- title
- image_path
- display_mode
- display_order
- is_pinned
- is_active
- starts_at
- ends_at
- copied_from_id
- created_by
- created_at
- updated_at
- deleted_at

Display modes:
- fit
- fill
- center

### live_messages
- id
- exam_session_id
- message
- level
- starts_at
- ends_at
- is_active
- created_by
- created_at

### voice_broadcasts
- id
- exam_session_id
- message_text
- audio_path
- level
- status
- published_at
- created_by
- created_at
- updated_at

Status:
- draft
- generated
- published
- cancelled

### viewer_sessions
- id
- exam_session_id
- workstation_name
- session_token_hash
- duty_started_at
- audio_enabled
- last_seen_at
- ip_address
- user_agent
- status
- created_at
- updated_at

Status:
- online
- ready
- offline

### voice_playback_logs
- id
- voice_broadcast_id
- viewer_session_id
- played_at
- playback_status
- error_message

### problem_reports
- id
- exam_session_id
- viewer_session_id
- reporter_workstation
- problem_type
- urgency
- description
- status
- assigned_to
- received_at
- resolved_at
- resolution_note
- created_at
- updated_at

### contact_channels
- id
- exam_session_id
- type
- label
- value
- qr_image_path
- display_order
- is_active

### activity_logs
- id
- user_id
- viewer_session_id
- role_context
- action
- module
- target_type
- target_id
- old_values_json
- new_values_json
- ip_address
- user_agent
- created_at

### system_settings
- id
- key
- value
- description
- updated_by
- updated_at

## 2. Index Recommendations

- exam_sessions(status)
- scenes(exam_session_id, is_active)
- display_state(exam_session_id)
- live_messages(exam_session_id, is_active)
- voice_broadcasts(exam_session_id, status, published_at)
- viewer_sessions(exam_session_id, status, last_seen_at)
- problem_reports(exam_session_id, status, urgency)
- activity_logs(created_at, module, action)


---

<!-- Source: 04_API_Bible.md -->

# 04 API Bible

## 1. Authentication

### POST /login
Admin/Executive login.

### POST /logout
Logout.

### POST /viewer/login
Viewer login with:
- exam_session_id
- workstation_name
- shared_password

### POST /viewer/enter-duty
Mark viewer ready and audio-enabled.

### POST /viewer/logout
End viewer session.

## 2. Live Display APIs

### GET /api/display/current
Returns:
- exam session
- display state
- current scene
- countdown values
- live message
- emergency state
- server time

Used by Presentation Display.

### GET /api/viewer/current
Returns:
- exam info
- countdown
- messages
- latest voice broadcast
- problem statuses
- server time

Used by Viewer Portal.

### POST /admin/live-control/scene
Change current scene.

### POST /admin/live-control/auto-playlist/start
Start playlist.

### POST /admin/live-control/auto-playlist/stop
Stop playlist.

### POST /admin/live-control/emergency
Send emergency scene.

## 3. Exam APIs

### GET /admin/exam-sessions
List sessions.

### POST /admin/exam-sessions
Create session.

### PUT /admin/exam-sessions/{id}
Update session.

### POST /admin/exam-sessions/{id}/start
Start exam.

### POST /admin/exam-sessions/{id}/pause
Pause exam.

### POST /admin/exam-sessions/{id}/resume
Resume exam.

### POST /admin/exam-sessions/{id}/extend
Extend exam.

### POST /admin/exam-sessions/{id}/end
End exam.

## 4. Announcements

### POST /admin/text-announcements
Create text announcement.

### PUT /admin/text-announcements/{id}
Update.

### POST /admin/text-announcements/{id}/copy
Copy.

### POST /admin/text-announcements/{id}/toggle
Enable/disable.

### POST /admin/text-announcements/reorder
Reorder.

Same pattern for image announcements.

## 5. Live Message

### POST /admin/live-messages
Create active live message.

### POST /admin/live-messages/{id}/disable
Disable message.

## 6. Voice Broadcast

### POST /admin/voice-broadcasts
Create TTS draft.

### POST /admin/voice-broadcasts/{id}/generate
Generate audio.

### POST /admin/voice-broadcasts/{id}/publish
Publish audio.

### GET /api/viewer/voice/latest
Viewer checks latest published voice.

### POST /api/viewer/voice/{id}/played
Viewer reports playback.

## 7. Problem Reports

### POST /viewer/problems
Viewer reports issue.

### GET /viewer/problems
Viewer sees own reports.

### GET /admin/problems
Admin lists all problems.

### PUT /admin/problems/{id}/status
Admin updates status.

### GET /executive/dashboard
Executive overview.

## 8. Health

### GET /api/health
Returns:
- app
- database
- storage
- server time


---

<!-- Source: 05_Laravel_Architecture.md -->

# 05 Laravel Architecture

## 1. Recommended Structure

```text
app/
  Actions/
  DTOs/
  Events/
  Http/
    Controllers/
    Requests/
    Middleware/
  Models/
  Policies/
  Repositories/
  Services/
  View/Components/
resources/
  views/
    admin/
    viewer/
    executive/
    display/
  css/
  js/
routes/
  web.php
  api.php
database/
  migrations/
  seeders/
```

## 2. Controllers

Keep thin. Delegate business logic to Services.

Examples:
- ExamSessionController
- LiveControlController
- TextAnnouncementController
- ImageAnnouncementController
- VoiceBroadcastController
- ViewerAuthController
- ProblemReportController
- ExecutiveDashboardController

## 3. Services

Examples:
- ExamSessionService
- DisplayStateService
- CountdownService
- LiveMessageService
- VoiceBroadcastService
- ViewerSessionService
- ProblemReportService
- AuditLogService

## 4. Policies

Use Policies for:
- managing users
- deleting records
- controlling exams
- publishing broadcasts
- viewing executive reports

## 5. Blade Components

Reusable components:
- status-badge
- countdown-card
- command-button
- live-message-bar
- connection-indicator
- audio-status
- problem-card
- data-table
- modal-confirm
- theme-switcher

## 6. Naming Conventions

- Tables: snake_case plural
- Models: singular PascalCase
- Controllers: PascalCaseController
- Services: PascalCaseService
- Routes: kebab-case
- Blade files: kebab-case

## 7. Time Handling

Always store timestamps in UTC or server standard, display in Asia/Bangkok.
Countdown must use server time.

## 8. Logging Pattern

Call AuditLogService for important actions.

Example actions:
- exam.started
- exam.paused
- scene.changed
- message.published
- voice.published
- viewer.ready
- problem.reported


---

<!-- Source: 06_UI_Design_System.md -->

# 06 UI Design System

## 1. Visual Identity

Style: Operation Command Center  
Tone: professional, clear, reliable, official, modern

## 2. Colors

### Light Mode
- Background: #F7F9F8
- Surface: #FFFFFF
- Primary Green: #006B3F
- Deep Green: #003D2B
- Gold: #C9A227
- Text: #1F2933
- Border: #E5E7EB

### Dark Mode
- Background: #071B14
- Surface: #0B261C
- Primary Glow Green: #00A86B
- Gold: #F2D16B
- Text: #FFFFFF
- Muted Text: #D1D5DB

### Status
- Success: #16A34A
- Warning: #F59E0B
- Danger: #DC2626
- Info: #2563EB

## 3. Typography

Use Thai-friendly font such as:
- Noto Sans Thai
- Sarabun

Scale:
- Display XL: 96-160px for countdown
- Display L: 64px
- H1: 40px
- H2: 32px
- H3: 24px
- Body: 16px
- Caption: 12-14px

## 4. Components

### Command Button
Large, clear, icon + label.

Types:
- Primary
- Secondary
- Warning
- Danger
- Ghost
- Outline

### Status Badge
Use color + icon + label.

### Countdown Widget
Elements:
- Title
- Large time
- Hour/min/sec labels
- Related exam info
- Live Communication Bar

### Live Communication Bar
Persistent footer message.
Levels:
- information: blue/green
- notice: blue
- warning: yellow
- emergency: red

### Emergency Scene
Full screen, high contrast, minimal text, strong visual hierarchy.

## 5. Layout Guidelines

Admin:
- Sidebar navigation
- Top bar with search and quick actions
- Cards for summary
- Tables for management

Viewer:
- Minimal navigation
- Big status indicators
- Problem report button
- Audio status visible

Executive:
- Responsive dashboard cards
- Charts
- Timeline
- Export controls

Presentation:
- Full-screen
- No sidebar
- Large typography
- Minimal clutter
- Always show server time and communication bar

## 6. Accessibility

- Sufficient contrast
- Keyboard navigable
- Clear focus states
- Avoid color-only status
- Use icons + text
- Responsive text sizes


---

<!-- Source: 07_User_Manual.md -->

# 07 User Manual

## 1. System Admin

### Login
Open admin URL and login with username/password.

### Manage Users
- Add Management Admin
- Add Executive
- Activate/deactivate accounts
- Reset password

### Delete Data
Only System Admin can permanently delete. Confirm dialog is required.

## 2. Management Admin

### Create Exam Session
1. Go to Exam Management
2. Click Create
3. Enter academic year, semester, exam type, date, round, start/end time
4. Set viewer shared password
5. Save

### Live Control
1. Open Live Control
2. Select current exam session
3. Choose scene
4. Send live message if needed
5. Start auto playlist if needed

### Text Announcement
1. Create announcement
2. Set level
3. Set font size
4. Preview
5. Publish

### Image Announcement
1. Upload image
2. Select fit/fill/center
3. Preview
4. Publish

### Voice Broadcast
1. Enter Thai text
2. Generate TTS
3. Preview
4. Publish
5. Check playback logs

## 3. Viewer

### Login
1. Open Viewer URL
2. Enter workstation/duty point name
3. Enter shared password
4. Login

### Enter Duty Station
1. Click "เข้าประจำสถานี"
2. Allow audio test
3. Confirm sound is heard
4. Wait for ready status

### Report Problem
1. Click Report Problem
2. Select problem type
3. Set urgency
4. Enter details
5. Submit

## 4. Executive

### Dashboard
Open Executive Dashboard to see:
- exam status
- problem totals
- problem severity
- response time
- trend
- reports

### Export
Use Export button for PDF/Excel in future phase.


---

<!-- Source: 08_Deployment_Testing.md -->

# 08 Deployment, Security, Testing

## 1. Server Requirements

- Linux Server
- PHP 8.4
- Composer
- MySQL 8+
- Nginx or Apache
- SSL certificate
- File storage permissions
- Cron enabled

## 2. Deployment Steps

1. Clone repository
2. Configure `.env`
3. Install Composer dependencies
4. Generate app key
5. Run migrations
6. Run seeders
7. Link storage
8. Configure web server
9. Enable HTTPS
10. Configure scheduler
11. Test login
12. Test polling
13. Test audio

## 3. Environment

Important `.env` values:
- APP_NAME
- APP_ENV
- APP_DEBUG=false
- APP_URL
- DB_CONNECTION
- DB_HOST
- DB_DATABASE
- DB_USERNAME
- DB_PASSWORD
- FILESYSTEM_DISK
- TIMEZONE=Asia/Bangkok

## 4. Security

- Disable debug in production
- Use HTTPS
- Strong admin passwords
- Rate limit login
- Validate file upload
- Hash viewer shared password
- Protect admin routes
- Audit logs
- Backup database

## 5. Backup

Daily:
- database dump
- uploaded files
- generated audio files

Retention:
- daily 14 days
- weekly 8 weeks
- monthly 12 months

## 6. Testing Plan

### Unit
- CountdownService
- DisplayStateService
- ViewerSessionService
- VoiceBroadcastService

### Feature
- Admin login
- Exam create/update
- Scene change
- Viewer login
- Enter duty station
- Problem report
- Voice broadcast

### UAT
- Admin starts exam
- Presentation display updates
- Viewer receives message
- Viewer receives sound
- Problem appears on dashboard
- Executive sees summary

## 7. Performance

Target:
- Polling response under 500ms
- Display update within 5 seconds
- Viewer audio detection within 5 seconds

## 8. Incident Handling

If server down:
- show connection lost message
- viewer should keep last known info visible
- admin health monitor should report issue


---

<!-- Source: 09_Roadmap.md -->

# 09 Roadmap

## Version 1.0
- Single room operation
- Laravel + MySQL
- Polling
- Admin live control
- Presentation display
- Viewer login with workstation name and shared password
- Enter duty station
- Text announcements
- Image announcements
- Live Communication Bar
- TTS broadcast
- Problem reports
- Executive dashboard
- Activity logs

## Version 1.1
- Better dashboard charts
- Report export
- Advanced notification center
- Health monitor
- More theme options

## Version 2.0
- Multi-room support
- Multi-campus support
- Room grouping
- Targeted broadcasts
- WebSocket real-time updates

## Version 3.0
- Push-to-talk
- Mobile app
- AI assistant
- Automatic incident summaries
- Predictive problem analytics

## Version 4.0
- Integrated exam platform API
- National-level exam operation dashboard
- Full command center suite
