# DORM DINER

A full stack e-commerce food ordering platform built for university students. Students browse a 
categorised digital menu, manage a basket, place orders, track calories and leave reviews - while 
admins manage stock, meals and order status through a dedicated dashboard.

Built as a group project for a university module (CS2TP), using an agile workflow with weekly sprints,
Trello for task tracking and GitHub for version control

**Live Demo:** https://cs2team34.cs2410-web01pvm.aston.ac.uk/dorm_diner_group34/home.php

<table>
  <tr>
    <td align="center">Homepage</td>
    <td align="center">Menu</td>
    <td align="center">Order Confirmation</td>
  </tr>
  <tr>
    <td><img src="screenshots/homepage.png" width="400"/></td>
    <td><img src="screenshots/menu.png" width="400"/></td>
    <td><img src="screenshots/order_confirmation.png" width="400"/></td>
  </tr>
</table>

## MY ROLE - TEAM LEADER AND BACKEND DEVELOPER

I led the team of 8 and worked across both backend and frontend

- **BACKEND:** designed and built the core order workflow - meal/order management, basket logic, checkout, order storage, and the returns system, connecting the database to the frontend end-to-end.
- **CHECKOUT VALIDATION:** identified and fixed gaps where invalid phone numbers and incomplete addresses were being accepted at checkout, redesigned the validation logic and sanitised inputs so the database only stored clean, consistent order data 
- **BRANDING:** designed the Dorm Diner Logo, each individual menu item and wrote all menu item content (name, description, nutritional data, dietary metadata).
- **LEADERSHIP:** ran weekly sprint planning and review meetings, coordinated task delegation via Trello, and helped resolve integration conflicts as backend and frontend components come together

## FEATURES
### For students:
- Browse a categorised menu (breakfast, lunch, dinner, snacks, desserts, bento boxes) with dietary filters
- Automatic calorie counter when adding items to the basket
- Wishlist and order history
- Leave and read reviews on meals
- Checkout with multiple payment options
- Return requests on past orders
- AI chatbot for meal suggestion, meal planning, etc.

<table>
  <tr>
    <td align="center">Menu Items</td>
    <td align="center">Basket</td>
    <td align="center">Wishlist</td>
  </tr>
  <tr>
    <td><img src="screenshots/meal_page.png" width="400"/></td>
    <td><img src="screenshots/basket.png" width="400"/></td>
    <td><img src="screenshots/wishlist.png" width="400"/></td>
  </tr>
</table>

<table>
  <tr>
    <td align="center">Reviews</td>
    <td align="center">Checkout</td>
  </tr>
  <tr>
    <td><img src="screenshots/signed_in_reviews.png" width="400"/></td>
    <td><img src="screenshots/checkout.png" width="400"/></td>
  </tr>
</table>

<table>
  <tr>
    <td align="center">Returns</td>
    <td align="center">AI chatbot</td>
  </tr>
  <tr>
    <td><img src="screenshots/return_request.png" width="400"/></td>
    <td><img src="screenshots/chatbot.png" width="400"/></td>
  </tr>
</table>

### For admin:
- Manage meals, stock levels and nutritional data
- Order Status management
- Activity log tracking every admin change, with optional comments for context

<table>
  <tr>
    <td align="center">Admin Dashboard</td>
    <td align="center">Activity Log</td>
  </tr>
  <tr>
    <td><img src="screenshots/admin_dashboard.png" width="400"/></td>
    <td><img src="screenshots/activity_log.png" width="400"/></td>
  </tr>
</table>

## TECH STACK
- FRONTEND: HTML, CSS, JavaScript
- BACKEND: PHP (session-based authentication, server-side validation)
- DATABASE: MySQL (relational schema - users, meals, orders, order_items, order_details, returns, reviews, wishlist, activity_log). Managed via phpMyAdmin
- DEPLOYMENT: Virtualmin-managed virtual server (Aston University web server)
- PROJECT MANAGEMENT: Trello (Agile), WhatsApp for team communication

## DEPLOYMENT
Deployed to university provided virtual server, managed through Virtualmin (file management, sub-server configuration, FTP)
with phpMyAdmin for database administration.

## SECURITY
- **Password Hashing -** bcrypt via PHP's password_hash()/password_verify() (replaced an earlier, weaker MD5 implementation)
- **Input Validation -** server side validation on all forms, including student email verification (.ac.uk domain enforcement)
- **Token-based password reset -** cryptographically secure 64-character token with a one-hour expiry, cleared after use
- **Email enumeration prevention -** password reset always returns an identical response regardless of whether the email exists
- **Session-based authentication -** session regenerated on login, destroyed on logout, with access checks on all protected pages.
- **Admin activity logs -** every stock/meal change is logged with a timestamp and optional comment for accountability
  
## SETUP 

1. Clone the repo
2. Import schema.sql into a MySQL database (e.g. via phpMyAdmin)
   
     [schema.sql is structure only - no personal data included]
   
3. Copy .env.example to .env and fill in your own database credentials
4. Point your local server (e.g. XAMPP) at the project folder
5. Open home.php in your browser
   
## WHAT I LEARNED
Early integration matters more than it seems in the planning phase. Building features in isolation creates hidden
dependencies that only surface once components are connected - our biggest issues came from merging backend logic with
frontend work that had evolved separately. 

Establishing shared convention early (consistent styling, naming, a single unified database connection file) made a real 
difference in reducing integration friction later on.

Leading the team also taught me that leadership in a technical project isn't just delegation - it's enabling the
team to work effectively through clear communication and shared expectations, which lines up closely with the Agile
principle we were following. 

The checkout validation issue was a good concrete lesson too: a system can look complete while still accepting bad
data, and it's worth deliberately testing edge cases (malformed input, incomplete forms - Null, Extreme, Invalid data)
rather than just a happy path.

---
*Group project - CS2TP GROUP 34, 2025/26* 

*Team Leader: Simran Gosal*
