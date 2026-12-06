# First steps

You have installed Moothold and can log in as the admin. These are the things to do before you invite anyone.

## 1. Name your forum

Open **Admin → Settings** (`/admin/settings`) and set the forum name. It appears in the header, in page titles and
in emails.

## 2. Decide who can register

In the same settings page, **Registration** controls who can create an account:

- **Public**: anyone can register.
- **Invite**: registration needs an invitation (the invitation workflow in the admin area is still being built).
- **Closed**: nobody can register; use this while you prepare the forum.

Admin approval of new members is planned (see the [roadmap](../roadmap.md)).

## 3. Create categories

Open **Admin → Categories** (`/admin/categories`). Every thread lives in exactly one category. Start with a few broad
ones; you can add more when they are needed. A name, a one-sentence description and a colour are enough.

!!! tip "Fewer is better"
    Three to six categories work well for a new forum. Many empty categories make a forum look abandoned.

## 4. Fill in the legal pages

Moothold has pages for the **imprint**, the **privacy policy** and the **forum rules** (`/legal/imprint`,
`/legal/privacy`, `/legal/rules`). They ship as templates. Replace the placeholders with your own information before
you open the forum to the public. Depending on your country you may be legally required to publish an imprint and a
privacy policy; the templates are a starting point, not legal advice.

## 5. Add extensions

Look through the [extension catalog](https://syntax-xxx.github.io/moothold-extensions/) and install what your forum
needs, see [Extensions and flavors](extensions.md). If your organisation already has a login system, connect it with
[single sign-on](sso.md).

## 6. Write the first thread

A welcome thread that says what the forum is for and how people should behave gives new members a reason to post.
Pin it so it stays on top.
