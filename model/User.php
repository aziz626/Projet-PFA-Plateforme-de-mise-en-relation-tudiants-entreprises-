<?php
class User {
    public $id;
    public $name;
    public $email;
    public $password;
    public $role;
    public $email_verified;
    public $status;
    public $created_at;

    public function __construct($name, $email, $password, $role = 'student', $email_verified = 0, $status = 'active', $created_at = null) {
        $this->name = $name;
        $this->email = $email;
        $this->password = $password;
        $this->role = $role;
        $this->email_verified = $email_verified;
        $this->status = $status;
        $this->created_at = $created_at;
    }
}
?>
