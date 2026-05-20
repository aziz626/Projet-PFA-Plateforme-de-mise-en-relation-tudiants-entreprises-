<?php
class Lesson {
    public $id;
    public $module_id;
    public $title;
    public $content;
    public $video_url;
    public $type;
    public $is_final;
    public $pdf_url;
    public $external_video_url;

    public function __construct($module_id, $title, $type = 'video', $content = '', $is_final = 0) {
        $this->module_id = $module_id;
        $this->title     = $title;
        $this->type      = $type;
        $this->content   = $content;
        $this->is_final  = $is_final;
    }
}
?>
