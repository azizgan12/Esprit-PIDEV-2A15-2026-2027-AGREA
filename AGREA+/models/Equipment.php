<?php

class Equipment
{
    private $equipment_id;
    private $user_id;
    private $name;
    private $category;
    private $brand;
    private $condition_status;
    private $quantity;
    private $price;
    private $location;
    private $description;
    private $image_path;
    private $available;
    private $created_at;
    private $updated_at;

    public function __construct(
        $name = "",
        $category = "other",
        $brand = "",
        $condition_status = "used",
        $quantity = 1,
        $price = null,
        $location = "",
        $description = "",
        $image_path = null,
        $available = 1,
        $user_id = null,
        $equipment_id = null
    ) {
        $this->name = $name;
        $this->category = $category;
        $this->brand = $brand;
        $this->condition_status = $condition_status;
        $this->quantity = $quantity;
        $this->price = $price;
        $this->location = $location;
        $this->description = $description;
        $this->image_path = $image_path;
        $this->available = $available;
        $this->user_id = $user_id;
        $this->equipment_id = $equipment_id;
    }

    public function getEquipmentId() { return $this->equipment_id; }
    public function getUserId() { return $this->user_id; }
    public function getName() { return $this->name; }
    public function getCategory() { return $this->category; }
    public function getBrand() { return $this->brand; }
    public function getConditionStatus() { return $this->condition_status; }
    public function getQuantity() { return $this->quantity; }
    public function getPrice() { return $this->price; }
    public function getLocation() { return $this->location; }
    public function getDescription() { return $this->description; }
    public function getImagePath() { return $this->image_path; }
    public function getAvailable() { return $this->available; }
    public function getCreatedAt() { return $this->created_at; }
    public function getUpdatedAt() { return $this->updated_at; }

    public function setEquipmentId($equipment_id) { $this->equipment_id = $equipment_id; }
    public function setUserId($user_id) { $this->user_id = $user_id; }
    public function setName($name) { $this->name = $name; }
    public function setCategory($category) { $this->category = $category; }
    public function setBrand($brand) { $this->brand = $brand; }
    public function setConditionStatus($condition_status) { $this->condition_status = $condition_status; }
    public function setQuantity($quantity) { $this->quantity = $quantity; }
    public function setPrice($price) { $this->price = $price; }
    public function setLocation($location) { $this->location = $location; }
    public function setDescription($description) { $this->description = $description; }
    public function setImagePath($image_path) { $this->image_path = $image_path; }
    public function setAvailable($available) { $this->available = $available; }
    public function setCreatedAt($created_at) { $this->created_at = $created_at; }
    public function setUpdatedAt($updated_at) { $this->updated_at = $updated_at; }
}
