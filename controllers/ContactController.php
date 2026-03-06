<?php

include_once 'config/Database.php';
include_once 'models/Contact.php';

class ContactController
{
  private $db;
  private $contact;

  public function __construct()
  {
    $database = new Database();
    $this->db = $database->getConnection();
    $this->contact = new Contact($this->db);
  }

  public function getAll()
  {
    $stmt = $this->contact->read();
    $num = $stmt->rowCount();

    if ($num > 0) {
      $contacts_arr = array();
      while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        extract($row);
        $contact_item = array(
          "id" => $id,
          "name" => $name,
          "email" => $email,
          "phone" => $phone,
          "created_at" => $created_at
        );
        array_push($contacts_arr, $contact_item);
      }
      $this->sendResponse(200, "Contacts retrieved successfully.", $contacts_arr);
    } else {
      $this->sendResponse(200, "No contacts found.", []);
    }
  }

  public function getOne($id)
  {
    $this->contact->id = $id;
    if ($this->contact->readSingle()) {
      $contact_arr = array(
        "id" => $this->contact->id,
        "name" => $this->contact->name,
        "email" => $this->contact->email,
        "phone" => $this->contact->phone,
        "created_at" => $this->contact->created_at
      );
      $this->sendResponse(200, "Contact retrieved successfully.", $contact_arr);
    } else {
      $this->sendResponse(404, "Contact not found.");
    }
  }

  public function create()
  {
    $data = json_decode(file_get_contents("php://input"));

    if (!empty($data->name) && !empty($data->phone)) {
      $this->contact->name = $data->name;
      $this->contact->phone = $data->phone;
      $this->contact->email = isset($data->email) ? $data->email : null;

      if ($this->contact->create()) {
        $this->sendResponse(201, "Contact created successfully.", ["name" => $this->contact->name]);
      } else {
        $this->sendResponse(503, "Unable to create contact.");
      }
    } else {
      $this->sendResponse(400, "Incomplete data. Name and Phone are required.");
    }
  }

  public function update($id)
  {
    $data = json_decode(file_get_contents("php://input"));

    $this->contact->id = $id;

    // Check if exists first
    if (!$this->contact->readSingle()) {
      $this->sendResponse(404, "Contact not found.");
      return;
    }

    if (!empty($data->name) && !empty($data->phone)) {
      $this->contact->name = $data->name;
      $this->contact->phone = $data->phone;
      $this->contact->email = isset($data->email) ? $data->email : $this->contact->email;

      if ($this->contact->update()) {
        $this->sendResponse(200, "Contact updated successfully.", $data);
      } else {
        $this->sendResponse(503, "Unable to update contact.");
      }
    } else {
      $this->sendResponse(400, "Incomplete data. Name and Phone are required.");
    }
  }
  public function delete($id)
  {
    $this->contact->id = $id;

    // Check if exists first
    if (!$this->contact->readSingle()) {
      $this->sendResponse(404, "Contact not found.");
      return;
    }

    if ($this->contact->delete()) {
      $this->sendResponse(200, "Contact deleted successfully.");
    } else {
      $this->sendResponse(503, "Unable to delete contact.");
    }
  }

  private function sendResponse($status, $message, $data = null)
  {
    http_response_code($status);
    if (is_null($data)) {
      echo json_encode(array(
        "status" => ($status >= 200 && $status < 300) ? "success" : "error",
        "message" => $message,
      ));
    } else {
      echo json_encode(array(
        "status" => ($status >= 200 && $status < 300) ? "success" : "error",
        "message" => $message,
        "data" => $data
      ));
    }
  }
}
