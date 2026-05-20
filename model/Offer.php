<?php
class Offer {
    public $id;
    public $company_id;
    public $title;
    public $description;
    public $type;
    public $location;
    public $required_level;
    public $skills;
    public $budget;
    public $deadline;
    public $status;
    public $created_at;
    public $slots;
    public $remote;
    public $views;
    public $updated_at;

    public function __construct($company_id, $title, $description, $type = 'internship', $location = '', $status = 'open') {
        $this->company_id  = $company_id;
        $this->title       = $title;
        $this->description = $description;
        $this->type        = $type;
        $this->location    = $location;
        $this->status      = $status;
    }
}
?>
