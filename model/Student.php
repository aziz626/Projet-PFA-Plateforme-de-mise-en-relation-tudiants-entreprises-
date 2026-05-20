<?php
class Student {
    public $id;
    public $user_id;
    public $university;
    public $level;
    public $specialty;
    public $location;
    public $skills;
    public $bio;
    public $cv_path;
    public $portfolio_link;
    public $xp;
    public $rating;
    public $avatar_path;
    public $last_daily_xp;

    public function __construct($user_id, $university = '', $specialty = '', $level = '', $xp = 0, $rating = 0) {
        $this->user_id   = $user_id;
        $this->university = $university;
        $this->specialty  = $specialty;
        $this->level      = $level;
        $this->xp         = $xp;
        $this->rating     = $rating;
    }
}
?>
