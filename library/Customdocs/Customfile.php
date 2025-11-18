<?php

namespace Icinga\Module\Customdocs;

class Customfile
{
    protected $path;

    public function __construct($path){
        $this->path = $path;
    }


    public function fetchFileList()
    {
        $currPath = $this->path;
        $files = scanDir($currPath);
        $outFiles = array();
        foreach ($files as $key => $link) {
            if(is_dir($currPath."/".$link)){
                continue;
            }

            $file = ['path'=>$currPath."/".$link, 'name'=>$link,'size'=>filesize($currPath."/".$link),'relativePath'=> $link,'project'=>'Global'];
            $outFiles[$currPath."/".$link]=$file;

        }
        $projects = $this->getProjects();
        foreach ($projects as $project) {
            $currPath = $this->path.DIRECTORY_SEPARATOR.$project;
            if(file_exists($currPath) && is_dir($currPath)){
                $files = scanDir($currPath);

            }else{
                $files=[];
            }
            foreach ($files as $key => $link) {
                if(is_dir($currPath."/".$link)){
                    continue;
                }

                $file = ['path'=>$currPath."/".$link, 'name'=>$link,'size'=>filesize($currPath."/".$link),'relativePath'=> $project.DIRECTORY_SEPARATOR.$link, 'project'=>$project];
                $outFiles[$currPath."/".$link]=$file;

            }

        }
        foreach ($outFiles as $key=>$value){
            foreach ($this->blacklist as $ignore){
                if(strpos($key,$ignore) !== false){
                    unset($outFiles[$key]);
                }
            }
        }
        return $outFiles;


    }
}