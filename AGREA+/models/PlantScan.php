<?php

class PlantScan
{
    private $scan_id;
    private $user_id;
    private $image_path;
    private $crop;
    private $notes;
    private $status;
    private $provider;
    private $disease;
    private $confidence;
    private $severity;
    private $summary;
    private $treatment;
    private $prevention;
    private $created_at;
    private $analyzed_at;

    public function __construct(
        $image_path = "",
        $crop = "",
        $notes = "",
        $user_id = null,
        $scan_id = null
    ) {
        $this->image_path = $image_path;
        $this->crop = $crop;
        $this->notes = $notes;
        $this->user_id = $user_id;
        $this->scan_id = $scan_id;
        $this->status = "pending";
    }

    public function getScanId() { return $this->scan_id; }
    public function getUserId() { return $this->user_id; }
    public function getImagePath() { return $this->image_path; }
    public function getCrop() { return $this->crop; }
    public function getNotes() { return $this->notes; }
    public function getStatus() { return $this->status; }
    public function getProvider() { return $this->provider; }
    public function getDisease() { return $this->disease; }
    public function getConfidence() { return $this->confidence; }
    public function getSeverity() { return $this->severity; }
    public function getSummary() { return $this->summary; }
    public function getTreatment() { return $this->treatment; }
    public function getPrevention() { return $this->prevention; }
    public function getCreatedAt() { return $this->created_at; }
    public function getAnalyzedAt() { return $this->analyzed_at; }

    public function setScanId($scan_id) { $this->scan_id = $scan_id; }
    public function setUserId($user_id) { $this->user_id = $user_id; }
    public function setImagePath($image_path) { $this->image_path = $image_path; }
    public function setCrop($crop) { $this->crop = $crop; }
    public function setNotes($notes) { $this->notes = $notes; }
    public function setStatus($status) { $this->status = $status; }
    public function setProvider($provider) { $this->provider = $provider; }
    public function setDisease($disease) { $this->disease = $disease; }
    public function setConfidence($confidence) { $this->confidence = $confidence; }
    public function setSeverity($severity) { $this->severity = $severity; }
    public function setSummary($summary) { $this->summary = $summary; }
    public function setTreatment($treatment) { $this->treatment = $treatment; }
    public function setPrevention($prevention) { $this->prevention = $prevention; }
    public function setCreatedAt($created_at) { $this->created_at = $created_at; }
    public function setAnalyzedAt($analyzed_at) { $this->analyzed_at = $analyzed_at; }
}
