# Current Task: M13 Design Overhaul (REVIEW.md item 25)

## Issues to Fix:
1. Thread page almost unstyled: author shows "member"/"U", raw bullets, missing post header/actions, cramped breadcrumb+title, raw datetime, cyan alert for login-to-reply
2. Forum name differs between pages ("Moothold Test" vs "Moothold Forum")
3. Home sidebar: default list bullets, large filled pills, "Latest: No new threads yet" when thread exists, thread row is big card not dense list, no category on row
4. Mobile header overflows at 390px
5. Admin dashboard: sidebar stretches full width, no content area, unstyled Logout button
6. Footer "Powered by · v1.0.0" has empty product name

Additional (items 27-29):
- Home: thread list + sidebar not side-by-side (list full width, sidebar below)
- Thread row repeats title as excerpt
- Stats show 0/0/0 but data exists
- Category counts are 0
- "Latest" box: "Just now" outside card
- Thread page: first post no author name, avatars show "U", raw datetime under title, title 16px (should be Fraunces 30px), "#" links look like noise, login-to-reply should be quiet text+button
- Admin: sidebar links wrap as paragraph, content pushed below viewport, Logout is browser-default button

## Root Cause:
Views use different CSS classes than moothold_design.css design system expects.
- moothold_design.css defines: .forum-layout, .forum-main, .forum-sidebar, .admin-layout, .admin-sidebar, .admin-main, .admin-content, .thread-posts, .post-row, .post-card, etc.
- Views use: .forum-main, .forum-sidebar, .thread-main, .thread-container, .admin-sidebar, .admin-main, .admin-container, etc.

## Plan:
1. Fix forum_home.page.php - align with design system layout classes
2. Fix forum_thread.page.php - align with design system post/card classes
3. Fix forum_admin.page.php - align with design system admin layout classes
4. Verify with devteam-browser screenshots
5. Run all acceptance tests

## Next subtask: Fix forum_home.page.php layout