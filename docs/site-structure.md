# Modular page structure v0.2

Approved home layout and logo retained. Public entry points are thin PHP
controllers; shared layout, page templates, and read-only database queries
reside in a protected runtime directory. The development deployment
keeps all source in Git and copies runtime code to private/application.

Services and contact are based on approved legacy content.
Training lists only active records; feedback shows only explicitly
published, clear/reviewed comments and valid ratings 1–10, without
participant names, employers, or legacy client metadata. News lists only
published articles. No historical records are published by this patch.
The feedback submission form, inquiry form, administrative account and
moderation workflows are future development tasks. The search is
parameterized; category, course, story and comment output is escaped.
All routes retain noindex protection until production approval.
