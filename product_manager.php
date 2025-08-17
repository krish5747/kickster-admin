<?php
class ProductManager {
    private $conn;
    private $messages = [];
    private $uploadDir = '../uploaded_img/';
    private $maxImageSize = 2000000; // 2MB
    private $allowedTypes = ['image/jpg', 'image/jpeg', 'image/png', 'image/webp'];

    public function __construct($conn) {
        $this->conn = $conn;
    }

    public function getMessages() {
        return $this->messages;
    }

    public function getProductById($id) {
        $stmt = $this->conn->prepare("SELECT * FROM `products` WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function updateProduct($data, $files) {
        try {
            // Validate basic product info
            if (!$this->validateProductData($data)) {
                return false;
            }

            // Update basic product info
            $this->updateBasicInfo($data);

            // Handle image updates
            $this->handleImageUpdate($data['pid'], 'image_01', $data['old_image_01'], $files['image_01']);
            $this->handleImageUpdate($data['pid'], 'image_02', $data['old_image_02'], $files['image_02']);
            $this->handleImageUpdate($data['pid'], 'image_03', $data['old_image_03'], $files['image_03']);

            $this->messages[] = 'Product updated successfully!';
            return true;
        } catch (PDOException $e) {
            $this->messages[] = 'Error updating product: ' . $e->getMessage();
            return false;
        }
    }

    private function validateProductData($data) {
        if (!preg_match('/^[A-Za-z]/', $data['name'])) {
            $this->messages[] = 'Product name must start with a letter.';
            return false;
        }

        if (!is_numeric($data['price']) || $data['price'] < 0) {
            $this->messages[] = 'Invalid product price.';
            return false;
        }

        return true;
    }

    private function updateBasicInfo($data) {
        $stmt = $this->conn->prepare("UPDATE `products` SET name = ?, price = ?, details = ? WHERE id = ?");
        $stmt->execute([
            filter_var($data['name'], FILTER_SANITIZE_STRING),
            filter_var($data['price'], FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION),
            filter_var($data['details'], FILTER_SANITIZE_STRING),
            $data['pid']
        ]);
    }

    private function handleImageUpdate($productId, $imageField, $oldImage, $newImage) {
        if (!empty($newImage['name'])) {
            if ($newImage['size'] > $this->maxImageSize) {
                $this->messages[] = ucfirst($imageField) . ' size is too large (max 2MB)!';
                return;
            }

            $imageName = $this->processImage($newImage);
            if ($imageName) {
                $this->updateImage($productId, $imageField, $imageName);
                $this->deleteOldImage($oldImage);
                $this->messages[] = ucfirst($imageField) . ' updated successfully!';
            }
        }
    }

    private function processImage($image) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $image['tmp_name']);
        finfo_close($finfo);

        if (!in_array($mime, $this->allowedTypes)) {
            $this->messages[] = 'Invalid image type. Only JPG, JPEG, PNG & WEBP allowed.';
            return false;
        }

        $ext = pathinfo($image['name'], PATHINFO_EXTENSION);
        $filename = uniqid() . '.' . $ext;

        if (move_uploaded_file($image['tmp_name'], $this->uploadDir . $filename)) {
            return $filename;
        }

        $this->messages[] = 'Failed to upload image.';
        return false;
    }

    private function updateImage($productId, $field, $imageName) {
        $stmt = $this->conn->prepare("UPDATE `products` SET $field = ? WHERE id = ?");
        $stmt->execute([$imageName, $productId]);
    }

    private function deleteOldImage($imageName) {
        if (!empty($imageName)) {
            @unlink($this->uploadDir . $imageName);
        }
    }
}
?>