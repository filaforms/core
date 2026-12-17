<?php

declare(strict_types=1);

namespace FilaForms\Core\Http\Controllers;

use FilaForms\Core\FilaForms;
use FilaForms\Core\Models\Form;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;

class PublicFormController extends Controller
{
    public function show(string $ulid): Response
    {
        $form = $this->getFormQuery()->findOrFail($ulid);

        return $this->authorizeAndShow($form);
    }

    private function authorizeAndShow(Form $form): Response
    {
        if (! $form->isAvailable()) {
            return response()->view('filaforms::public.unavailable', [
                'form' => $form,
                'message' => __('filaforms::public.messages.errors.form_unavailable'),
            ], 403);
        }

        if ($form->hasReachedSubmissionLimit()) {
            return response()->view('filaforms::public.unavailable', [
                'form' => $form,
                'message' => __('filaforms::public.messages.errors.form_full'),
            ], 200);
        }

        return response()->view('filaforms::public.show', ['form' => $form]);
    }

    /** @return Builder<Form> */
    private function getFormQuery(): Builder
    {
        return FilaForms::formModel()::query();
    }
}
