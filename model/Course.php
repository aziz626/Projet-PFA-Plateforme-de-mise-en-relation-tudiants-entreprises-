<?php
class Course {
    public $id;
    public $creator_id;
    public $title;
    public $description;
    public $category;
    public $level;
    public $duration;
    public $lessons_count;
    public $thumbnail;
    public $is_paid;
    public $price;
    public $status;
    public $created_at;
    public $min_rank;

    public function __construct($creator_id, $title, $description, $category = '', $level = '', $thumbnail = '', $status = 'pending') {
        $this->creator_id  = $creator_id;
        $this->title       = $title;
        $this->description = $description;
        $this->category    = $category;
        $this->level       = $level;
        $this->thumbnail   = $thumbnail;
        $this->status      = $status;
    }
}
?>
