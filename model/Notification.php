<?php
class Notification {
    public $id;
    public $user_id;
    public $title;
    public $message;
    public $type;
    public $link;
    public $is_read;
    public $created_at;

    public function __construct($user_id, $title, $message, $type = 'system', $is_read = 0) {
        $this->user_id = $user_id;
        $this->title   = $title;
        $this->message = $message;
        $this->type    = $type;
        $this->is_read = $is_read;
    }
}
?>
