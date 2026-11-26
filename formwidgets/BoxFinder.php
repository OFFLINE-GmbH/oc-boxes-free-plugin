<?php

namespace OFFLINE\Boxes\FormWidgets;

use Backend\Classes\FormWidgetBase;
use Backend\Widgets\Form;
use Illuminate\Support\Facades\Lang;
use October\Rain\Database\Scopes\MultisiteScope;
use OFFLINE\Boxes\Models\Box;
use OFFLINE\Boxes\Models\Page;

/**
 * BoxFinder Form Widget
 */
class BoxFinder extends FormWidgetBase
{
    protected const PREFIX = 'BoxFinder';

    /**
     * @inheritDoc
     */
    protected $defaultAlias = 'offline_boxes_box_finder';

    /**
     * @inheritDoc
     */
    public function render()
    {
        $this->prepareVars();

        return $this->makePartial('form');
    }

    /**
     * @inerhitDoc
     */
    public function init()
    {
        $postedPageId = post(self::PREFIX . '.reference_page');
        $postedBoxId = post(self::PREFIX . '.reference_box');

        // Pre-fill the dropdowns from the saved reference on the initial
        // render. Posted values take precedence so changing the page keeps
        // the Box dropdown empty.
        $isInitialRender = !post(self::PREFIX);
        $reference = $isInitialRender && $this->model->references_box_id
            ? $this->model->reference
            : null;

        $widget = new Form($this->controller, (object)[
            'arrayName' => self::PREFIX,
            'model' => $this->model,
            'fields' => [
                'reference_page' => [
                    'type' => 'dropdown',
                    'label' => Lang::get('offline.boxes::lang.page'),
                    'emptyOption' => '-- ' . Lang::get('offline.boxes::lang.please_select'),
                    'options' => 'OFFLINE\Boxes\FormWidgets\BoxFinder::getPageOptions',
                    'value' => $isInitialRender ? $reference?->holder?->id : $postedPageId,
                    // TODO: This is somehow registered for each Box on the page and results in one request per box.
                    'changeHandler' => 'onReferencePageChange',
                ],
                'reference_box' => [
                    'type' => 'dropdown',
                    'label' => Lang::get('offline.boxes::lang.box'),
                    'emptyOption' => '-- ' . Lang::get('offline.boxes::lang.please_select'),
                    'options' => 'OFFLINE\Boxes\FormWidgets\BoxFinder::getBoxOptions',
                    'value' => $isInitialRender ? $this->model->references_box_id : $postedBoxId,
                    'trigger' => [
                        'action' => 'hide',
                        'condition' => 'value[]',
                        'field' => 'page',
                    ],
                ],
            ],
        ]);

        $widget->bindToController();

        $this->vars['widget'] = $widget;
    }

    public static function getPageOptions()
    {
        return Page::getAllSitePages();
    }

    public function onReferencePageChange()
    {
        return [sprintf('#Form-field-%s-reference_box-group', self::PREFIX) => $this->vars['widget']->renderField('reference_box')];
    }

    public static function getBoxOptions($model = null)
    {
        $id = post(self::PREFIX . '.reference_page');

        // On the initial render there is no posted page, so fall back to the
        // holder page of the saved reference. Without this the Box dropdown
        // has no options and appears empty.
        if (!$id && $model instanceof Box && $model->references_box_id) {
            $id = $model->reference?->holder?->id;
        }

        $page = Page::currentDrafts()
            ->with(['boxes' => function ($q) {
                $q->where('partial', '<>', 'Boxes\\Internal\\Reference')->withoutGlobalScope(MultisiteScope::class);
            }])
            ->where(fn ($q) => $q->where('origin_page_id', $id)->orWhere('id', $id))
            ->first();

        if (!$page) {
            return [];
        }

        return Box::getBoxOptions($page);
    }

    /**
     * prepareVars for view data
     */
    public function prepareVars()
    {
        $this->vars['name'] = $this->formField->getName();
        $this->vars['value'] = $this->getLoadValue();
        $this->vars['model'] = $this->model;
    }

    /**
     * @inheritDoc
     */
    public function getSaveValue($value)
    {
        return $value;
    }
}
