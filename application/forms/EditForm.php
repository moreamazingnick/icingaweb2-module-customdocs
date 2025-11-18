<?php
/* Icinga Web 2 | (c) 2014 Icinga Development Team | GPLv2+ */

namespace Icinga\Module\Customdocs\Forms;


use Exception;
use Icinga\Web\Form;
use Icinga\Web\Notification;
use Icinga\Web\Url;

class EditForm extends Form
{

    protected $path;
    protected $datatext;
    protected $dataname;

    public function __construct($dataname){
        $this->dataname = $dataname;
        parent::__construct();
    }
    /**
     * {@inheritdoc}
     */
    public function init()
    {
        $this->setName('form_customdocs_edit');
    }


    public function setStorePath($path)
    {
        $this->path = $path;
        return $this;
    }
    public function setText($text)
    {
        $this->datatext = $text;
        return $this;
    }
    /**
     * @see Form::onSuccess()
     */
    public function onSuccess()
    {
        try {
            $this->setText($this->getValue('config'));



            if ($this->getElement('btn_submit_save_file')->getValue() !== null) {
                // Store the view to its YAML file
                file_put_contents($this->path.DIRECTORY_SEPARATOR.$this->dataname,$this->getValue("config"));
                Notification::success($this->translate('File successfully saved'));
            }

            return true;
        } catch (Exception $e) {
            $this->error(sprintf('Could not save file: %s', $e->getMessage()));
            return false;
        }
    }

    public function getRedirectUrl()
    {

        $this->redirectUrl = Url::fromPath('customdocs/file/edit', ['name' => $this->dataname]);

        return parent::getRedirectUrl();
    }

    /**
     * Populate form
     *
     * @see Form::onRequest()
     */
    public function onRequest()
    {
        $values = [];
        $values['name'] = $this->dataname;
        $values['config'] = $this->datatext;

        $this->populate($values);
    }
    private function getMode($string){
        if (substr($string, -5) === '.yaml' || substr($string, -4) === '.yml') {
            return "yaml";
        }elseif (substr($string, -3) === '.md' ) {
            return "markdown";
        } else {
            return "text";
        }
    }
    /**
     * @see Form::createElements()
     */
    public function createElements(array $formData)
    {

        $this->addElement(
            'textarea',
            'config',
            [
                'label' => ucfirst($this->getMode($this->dataname)). " ". $this->translate('Content'),
                'class' => 'code-editor codemirror',
                'decorators' => [
                    ['Label', ['tag' => 'div', 'separator' => '']],
                    ['HtmlTag', ['tag' => 'div']],
                    'ViewHelper'
                ],
                'data-codemirror-mode' => $this->getMode($this->dataname)
            ]
        );

        $this->addElement(
            'submit',
            'btn_submit_save_file',
            [
                'ignore'     => true,
                'label'      => $this->translate('Save to config file'),
                'decorators' => ['ViewHelper']
            ]
        );


    }
}
