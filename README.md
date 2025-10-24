# 🎓 Student Leave Management System  

A complete **web-based Leave Management System** built using **PHP and MySQL**, designed for colleges and educational institutions to handle student leave requests digitally and efficiently.  

Students can apply for **General**, **Pre-On-Duty**, or **Post-On-Duty** leaves. Each leave request is assigned to a specific admin or faculty member, who can review, approve, or reject it. The system includes **Google Login**, **email OTP verification**, and **automated email notifications** for status updates.

---

## 🚀 Features  

✅ **User Roles**  
- **Students** – Apply for leave, upload documents, and track request status.  
- **Admins/Teachers** – Approve/reject assigned leave requests and manage student applications.  

✅ **Core Functionalities**  
- Leave types: General / Pre-On-Duty / Post-On-Duty  
- Role-based access control  
- Email OTP verification (Forgot Password) using **PHPMailer**  
- Google Sign-In integration  
- Leave cancellation and history tracking  
- Proof document uploads  
- Notification emails on approval/rejection  
- Simple and clean UI  

✅ **Admin Capabilities**  
- Approve or reject leave requests  
- View only assigned student applications  
- Access all leave history for monitoring  

✅ **Student Capabilities**  
- Apply for leave online  
- Upload supporting documents  
- Track approval status  
- Cancel pending leave if necessary  

---

## 🧰 Technologies Used  

| Layer | Technology |
|:------|:------------|
| **Frontend** | HTML5, CSS3, JavaScript |
| **Backend** | PHP |
| **Database** | MySQL |
| **Mail Service** | PHPMailer |
| **Authentication** | Google OAuth (Google Login) |
| **Server** | Apache / Nginx |
| **Tools** | Composer, XAMPP/WAMP/Laragon |

---

## ⚙️ Installation & Setup  

### 1️⃣ Clone the Repository  
```bash
git clone https://github.com/thavaneshmuthuraja/Student_Leave_Management_System.git
```

### 2️⃣ Import the Database  
1. Open **phpMyAdmin**.  
2. Create a new database, e.g., `student_leave_db`.  
3. Import the SQL file from the project’s `/database/` folder  
   *(Example: `student_leave_db.sql`)*

### 3️⃣ Configure Database Connection  

Edit your `config.php` file and update your MySQL credentials:

```php
<?php
$servername = "localhost";
$username   = "root";
$password   = "";
$database   = "student_leave_db";

$conn = mysqli_connect($servername, $username, $password, $database);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}
?>
```

### 4️⃣ Run the Project  
1. Start **XAMPP** or **Laragon**.  
2. Place the project in the `htdocs` (or `www`) folder.  
3. Visit in your browser:  
```
http://localhost/Student_Leave_Management_System/
```

---

## 🔐 Authentication Flow  

- Users log in using credentials or Google Login (OAuth).  
- If password reset is needed, an OTP verification is sent via **PHPMailer**.  
- Upon login:  
  - **Students:** Can submit new leave requests and view their history.  
  - **Admins/Teachers:** See only leave requests assigned to them.  
- Approval/rejection automatically updates the database and sends an email notification.

---

## 🧩 Folder Structure  

```
Student_Leave_Management_System/
│
├── assets/    # CSS, JS, and image files
├── config/    # Database configuration
├── includes/  # Reusable PHP components
├── student/   # Student dashboard and forms
├── admin/     # Admin dashboard
├── database/  # SQL database file
├── mailer/    # PHPMailer setup
└── index.php  # Main entry point
```

---

## 📸 Screenshots  
 - **Login Page**
![Login Page Screenshot](https://github.com/user-attachments/assets/c2ca6fd2-4ce1-4230-aebc-4f9c67a9cd7b)

- **Student Dashboard**
![Student Dashboard Screenshot](https://github.com/user-attachments/assets/91b07fed-0619-4d93-826c-0ba53eedbc32)

- **Leave Request Form**
  ![Leave Request Form Screenshot](https://github.com/user-attachments/assets/d54f61e4-b0c5-4c01-85e6-4f6ce33001fe)
- **Faculty Dashboard**
 ![Faculty Dashboard Screenshot](https://github.com/user-attachments/assets/c09cd2bb-5842-4a34-9205-aafd66e5fdf0)


---

## 🧠 Future Enhancements  

- Push/email notifications for leave expiry  
- Dashboard analytics (leave trends, student stats)  
- Multi-admin role support  
- Integration with mobile app (Flutter or React Native)  

---


## 🌟 Acknowledgements  

Special thanks to:  
- **PHPMailer** for email integration  
- **Google OAuth** for secure authentication  
