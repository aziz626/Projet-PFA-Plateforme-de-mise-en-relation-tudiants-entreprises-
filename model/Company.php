<?php
class Company {
    public $id;
    public $user_id;
    public $company_name;
    public $sector;
    public $location;
    public $description;
    public $website;
    public $is_verified;
    public $xp;
    public $rating;
    public $logo;
    public $cover_image;
    public $phone;
    public $size;
    public $founded_year;
    public $linkedin;
    public $status;
    public $updated_at;

    public function __construct($user_id, $company_name, $sector = '', $location = '', $is_verified = 0, $xp = 0, $rating = 0) {
        $this->user_id      = $user_id;
        $this->company_name = $company_name;
        $this->sector       = $sector;
        $this->location     = $location;
        $this->is_verified  = $is_verified;
        $this->xp           = $xp;
        $this->rating       = $rating;
    }
}
?>
