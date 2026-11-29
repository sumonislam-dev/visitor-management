# Visitor Management System — User Manual

**Who this is for:** reception staff, security staff and administrators who register visitors, check them out and manage the system.
**Version:** November 2026

---

## Contents

1. [What the system does](#1-what-the-system-does)
2. [Who can do what](#2-who-can-do-what)
3. [The visitor kiosk](#3-the-visitor-kiosk)
4. [Signing in and your account](#4-signing-in-and-your-account)
5. [Dashboard](#5-dashboard)
6. [Visitors list](#6-visitors-list)
7. [Checking visitors out](#7-checking-visitors-out)
8. [Pending visitors](#8-pending-visitors)
9. [Adding a visitor from the admin panel](#9-adding-a-visitor-from-the-admin-panel)
10. [Administrator tasks](#10-administrator-tasks)
11. [Daily routine](#11-daily-routine)
12. [Troubleshooting](#12-troubleshooting)

---

## 1. What the system does

The Visitor Management System records everyone who visits the office:

- Visitors **register themselves** at the kiosk (a computer or tablet at reception). They enter their details, take a photo and receive a visitor card.
- Staff can see **who is on site right now**, who each visitor came to meet, and **check visitors out** when they leave.
- Administrators manage the lists of **departments**, **employees** and **user accounts**, and can see an **activity log** of who did what.

Every visitor card number can only be used by one person at a time. A card becomes free again once its holder is checked out.

---

## 2. Who can do what

There are three kinds of users.

| | Visitor at the kiosk (not signed in) | Author (reception staff) | Admin |
|---|:---:|:---:|:---:|
| Register at the kiosk | ✔ | ✔ | ✔ |
| See the dashboard | | ✔ | ✔ |
| See, search and filter visitors | | ✔ | ✔ |
| Add a visitor from the admin panel | | ✔ | ✔ |
| Check out visitors and guests | | ✔ | ✔ |
| Change own password | | ✔ | ✔ |
| Manage departments | | | ✔ |
| Manage employees (add, edit, enable, disable) | | | ✔ |
| Manage user accounts | | | ✔ |
| See the activity log | | | ✔ |

**Things nobody can do in the system:**

- edit or delete a visitor record, or undo a checkout;
- delete an employee or a user (they are **disabled** instead);
- reset a forgotten password themselves (an administrator does it);
- edit or delete activity log entries.

---

## 3. The visitor kiosk

The kiosk is the home page of the system (for example `http://<server-address>/`). It is meant to stay open on the reception computer all day. Nobody needs to sign in to use it.

### 3.1 Registering a visitor

1. **Visitor Phone** — enter the phone number first.
   If this person has visited before, their name, email, organization, address and type are **filled in automatically**. Check them and correct anything that has changed.
2. **Visitor Name** — full name.
3. **Visitor From** — choose one: *Factory*, *Brand*, *Trade Union* or *Others*.
4. **Visitor Organization** — the company or organization they come from.
5. **Visitor Email** — required only when *Visitor From* is **Brand**; optional otherwise.
6. **Visitor Address**.
7. **Whom to Meet** — choose the employee they are visiting. Only **active** employees are listed.
8. **Visitor Card ID** — the number on the physical visitor card you hand over.
   The system checks the number immediately. If it is already in use, you will see **"Card ID Not Available"** — pick another card.
9. **Reason** — the purpose of the visit.
10. **Visitor Photo** — press **Take Photo**. If the picture is not good, press **Retake Photo**.
    A photo is required on the kiosk.
11. Press **Submit Registration**.

When it works, a green **"Visitor registration successful"** message appears and the form clears, ready for the next visitor.

Press **Reset** at any time to clear the form and start again.

### 3.2 Visitors who bring guests

If the visitor arrives with other people (colleagues, drivers, interpreters), add them as **Accompanying Guests**:

1. Press **Add Guest**.
2. Fill in the guest's **name**, **card ID**, **organization**, **phone** and **address**. Email is optional.
3. Repeat for each guest. Use the red **×** button to remove a row you added by mistake.

Every guest needs their **own card**. A guest card cannot be the same as the main visitor's card or another guest's card.

### 3.3 Kiosk messages

| Message | What it means | What to do |
|---|---|---|
| Card ID Not Available / already in use | Someone who has not been checked out still has that card. | Use a different card, or check the previous holder out first. |
| Duplicate Card ID | Two people on this form have the same card number. | Give each person a different card. |
| Please take a photo of the visitor | No photo was taken. | Press **Take Photo**. |
| Please select an employee to meet | *Whom to Meet* is empty. | Choose an employee. |
| Please fill in all required fields correctly | A required field is empty or wrong (shown in red). | Correct the highlighted fields. |
| Session Expired — please try again | The page had been open a long time. | Press **Submit Registration** again. |
| Too many requests. Please wait a minute | Many registrations were sent very quickly. | Wait one minute and try again. |
| Connection issue | The kiosk cannot reach the server. | Check the network cable / Wi-Fi, then try again. |

---

## 4. Signing in and your account

### 4.1 Signing in

1. Go to `http://<server-address>/login`.
2. Enter your **email** and **password**.
3. Press **Log in**. You will see the **Dashboard**.

After several wrong passwords in a row, sign-in is blocked for about a minute. Wait and try again.

If you see **"Your account has been disabled"**, an administrator has switched your account off. Contact an administrator.

### 4.2 Signing out

Click the small arrow next to your name at the top of the left menu and choose **Sign Out**. Always sign out on shared computers.

### 4.3 Changing your password

1. Click the arrow next to your name at the top of the left menu.
2. Choose **Change Password**.
3. Enter your **current password**, then the **new password** twice.
   The new password must be at least **8 characters** and different from the current one.
4. Press **Update Password**.

You stay signed in on this computer. Any **other** computer or browser where you were signed in is signed out automatically.

### 4.4 Forgotten password

There is no "forgot password" link. Ask an **administrator** to set a new password for you (see [10.3](#103-users)). Then sign in and change it to one only you know.

---

## 5. Dashboard

The dashboard is the first page after signing in. It shows:

- **Today's Visitors**, **Yesterday Visitors**, **Last 7 Days Visitors** and **Last 30 Days Visitors** — how many visitors checked in during each period.
- **Total Visitors Till Date** — everyone ever registered.
- **Total Unchecked Visitors** — visitors who are still on site (not checked out).
- **Today's Visitors List** — everyone who checked in today, with their host and guest count.

---

## 6. Visitors list

Open **Visitors** in the left menu.

### 6.1 Filtering and searching

Use the filter panel above the table:

- **From / To date** — only visitors who checked in between these dates (both days included).
- **Status** — on site (pending checkout) or checked out.
- **Visitor type**, **Department**, **Employee**.

Press **Filter** to apply, or **Reset** to clear all filters.

The **Search** box above the table finds visitors by **name, phone, organization or card number**. Click a column heading to sort by that column.

### 6.2 Reading the table

- **Out Time** shows *Pending Checkout* in red while the visitor is still on site.
- **Guests** shows two badges: **T** = total guests, **P** = guests still on site (red when more than zero).

### 6.3 Row buttons

- **View** — opens the visitor's full details and photo.
- **Guests** — shows the visitor's guests, with a checkout button for each guest still on site. (Only shown if the visitor brought guests.)
- **Checkout** — checks the visitor out. (Only shown while the visitor is on site.)

---

## 7. Checking visitors out

Check a visitor out **when they leave**, so their card becomes free and the "on site" numbers stay correct.

### 7.1 Checking out a visitor

1. In **Visitors** or **Pending Visitors**, find the visitor (searching by card number is quickest).
2. Press **Checkout**.
3. A window asks *"Are you sure you want to checkout …?"*
   If the visitor has guests, the box **"Also checkout all … guests"** is ticked. Leave it ticked if everyone is leaving together; untick it if some guests are staying.
4. Confirm.

The out time is recorded and the card can be given to someone else.

### 7.2 Checking out a single guest

1. Press **Guests** on the visitor's row.
2. Press the checkout button next to the guest who is leaving.

Checkouts cannot be undone, so make sure you have the right person.

---

## 8. Pending visitors

**Pending Visitors** in the left menu lists only visitors who are **still on site**. It works like the Visitors list (search, filter, view, guests, checkout).

Use it at the end of the day to check that everyone who left has been checked out.

---

## 9. Adding a visitor from the admin panel

Use this when a visitor could not use the kiosk (for example the kiosk is out of order).

1. Sign in, then go to `http://<server-address>/visitors/create`.
   (This form is not linked from the menu; bookmark it if you use it often.)
2. Fill in the same details as on the kiosk. A photo can be taken with the computer's camera if one is available.
3. Save.

The same rules apply as on the kiosk: the card must be free and the host must be an active employee. Guests can only be added on the kiosk.

---

## 10. Administrator tasks

The menu items in this section are only visible to **Admin** users.

### 10.1 Departments

Open **Departments**.

- **Add** — enter the department name and a short name.
- **Edit** — change the name or short name.
- **Delete** — only possible when **no employees** belong to the department. Otherwise you see *"Delete Restricted"*; move or disable those employees first.

### 10.2 Employees

Open **Employees**. The counters at the top show **total**, **active** and **inactive** employees. Disabled employees appear greyed out at the bottom of the list.

- **Add** — department, name, designation, employee ID, phone, email, joining date, about and an optional photo. New employees are active.
- **View** / **Edit** — change details, photo, joining date or resign date. Editing does **not** change whether the employee is active.
- **Disable / Enable** — press the button on the row and confirm. The row updates immediately without reloading the page.

**Disabled employees no longer appear in "Whom to Meet"** on the kiosk or the admin visitor form. Their past visits stay in the records. Disable an employee when they leave the company or should not receive visitors.

Employees cannot be deleted.

### 10.3 Users

Open **Users** to manage who can sign in to the system.

**Add a user**

1. Press **Add User**.
2. Enter **full name**, **username** (letters, numbers, dots, dashes and underscores), **email** (used to sign in) and **phone**.
3. Choose the **role**:
   - **Admin** — everything in this manual.
   - **Author** — visitors only (dashboard, visitor lists, add visitor, checkout).
4. Enter a **password** (at least 8 characters) twice.
5. Press **Create User**. Give the person their email and password, and ask them to change the password after their first sign-in.

**Edit a user / reset a password**

1. Press the **edit** (pencil) button on the user's row.
2. Change the details as needed.
3. To reset the password, type a new password twice in **Reset Password**. Leave these boxes **empty** to keep the current password.
4. Press **Save Changes**.

A password reset signs that user out on every computer.

**Disable / enable a user**

Press the red **disable** button (or the green **enable** button) on the row and confirm.

- A disabled user **cannot sign in**, and is signed out immediately if they are using the system.
- Users are never deleted, so their history in the activity log stays complete.

**Safety rules:** you cannot disable your own account or change your own role. This ensures there is always at least one active administrator.

### 10.4 Activity log

Open **Activity Log** to see who did what and when. Newest entries are first, 50 per page.

Filter by **user**, **action**, **date range**, or search the description (for example a visitor's or employee's name).

What is recorded:

| Area | Recorded actions |
|---|---|
| Sign-in | Signed in, signed out, failed sign-in (with the email that was tried), sign-in attempt by a disabled account |
| Users | Created, updated (old → new values), password reset, enabled, disabled, user changed own password |
| Employees | Created, updated (old → new values), enabled, disabled |
| Departments | Created, updated, deleted |
| Visitors | Added from the admin panel, checked out (with number of guests), guest checked out |

Notes:

- Registrations made on the **kiosk** are not in the log; they are in the Visitors list.
- Passwords are never recorded.
- Log entries cannot be edited or deleted.
- Many **failed sign-ins** for the same email may mean someone is guessing a password.

---

## 11. Daily routine

**Morning**

- Make sure the kiosk page is open at reception and the camera works.
- Open **Pending Visitors**. Anyone still listed from a previous day was probably never checked out — confirm they have left and check them out.

**During the day**

- Hand out a card for every visitor and every guest.
- Collect the card when a visitor leaves and **check them out straight away**.

**End of day**

- Open **Pending Visitors** and make sure only people who are really still on site are listed.

**Administrators, regularly**

- Disable employees who have left the company.
- Disable user accounts of staff who no longer need access.
- Glance at the **Activity Log** for unusual activity, such as many failed sign-ins.

---

## 12. Troubleshooting

| Problem | Solution |
|---|---|
| The kiosk says a card is in use, but the person has left. | They were not checked out. Find them by card number in **Pending Visitors** and check them out. |
| An employee is missing from "Whom to Meet". | The employee is disabled or not added yet. An admin can enable or add them in **Employees**. |
| The camera does not show a picture. | Allow camera access in the browser (camera icon in the address bar), check the camera cable, then reload the page. |
| A visitor's photo is not shown. | Some older records have no photo. A placeholder image is shown instead. |
| I cannot see Departments, Employees, Users or Activity Log. | These are for Admin users only. |
| I am sent back to the dashboard with "Access Denied — You do not have permission to access this page". | Your role does not allow that page. Ask an administrator if you need access. |
| I forgot my password. | Ask an administrator to reset it. |
| "Your account has been disabled". | Contact an administrator. |
| I was signed out unexpectedly. | Your password was changed or reset (by you elsewhere, or by an admin), or your account was disabled. Sign in again or contact an administrator. |
| Sign-in is blocked after wrong passwords. | Wait about one minute and try again. |

For problems not listed here, contact your system administrator.
