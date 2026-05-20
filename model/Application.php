<?php
class Application {
    public $id;
    public $offer_id;
    public $student_id;
    public $cover_letter;
    public $status;
    public $match_score;
    public $created_at;
    public $company_review;
    public $company_stars;

    public function __construct($offer_id, $student_id, $cover_letter = '', $status = 'pending', $match_score = 0) {
        $this->offer_id     = $offer_id;
        $this->student_id   = $student_id;
        $this->cover_letter = $cover_letter;
        $this->status       = $status;
        $this->match_score  = $match_score;
    }
}
?>
