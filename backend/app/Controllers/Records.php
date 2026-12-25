<?php

namespace App\Controllers;

use App\Libraries\RecordValidator;

/**
 * Visits. Notice there is no user_id anywhere in this file: $this->records()
 * already means "the logged-in user's records".
 */
class Records extends BaseController
{
    public function index()
    {
        return $this->json(['records' => $this->records()->all()]);
    }

    public function show(string $id)
    {
        $record = $this->records()->find((int) $id);

        return $record === null ? $this->notFound() : $this->json(['record' => $record]);
    }

    public function create()
    {
        $validator = new RecordValidator();
        $data      = $validator->validate($this->input());

        if ($validator->errors !== []) {
            return $this->fail('Some fields need another look.', 422, $validator->errors);
        }

        return $this->json(['record' => $this->records()->create($data)], 201);
    }

    public function update(string $id)
    {
        // Ownership before validation, so a stranger always just gets a 404.
        if ($this->records()->find((int) $id) === null) {
            return $this->notFound();
        }

        $validator = new RecordValidator();
        $data      = $validator->validate($this->input());

        if ($validator->errors !== []) {
            return $this->fail('Some fields need another look.', 422, $validator->errors);
        }

        return $this->json(['record' => $this->records()->update((int) $id, $data)]);
    }

    public function delete(string $id)
    {
        return $this->records()->delete((int) $id) ? $this->json(['message' => 'Deleted.']) : $this->notFound();
    }

    public function restore(string $id)
    {
        $record = $this->records()->restore((int) $id);

        return $record === null ? $this->notFound() : $this->json(['record' => $record]);
    }
}
