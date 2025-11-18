# Installation <a id="module-customdocs-installation"></a>

## Requirements <a id="module-customdocs-installation-requirements"></a>

* Icinga Web 2 (&gt;= 2.12.2)
* PHP (&gt;= 7.3)

## Installation from .tar.gz <a id="module-customdocs-installation-manual"></a>

Download the latest version and extract it to a folder named `customdocs`
in one of your Icinga Web 2 module path directories.

## Enable the newly installed module <a id="module-customdocs-installation-enable"></a>

Enable the `customdocs` module either on the CLI by running

```sh
icingacli module enable customdocs
```

Or go to your Icinga Web 2 frontend, choose `Configuration` -&gt; `Modules`, chose the `customdocs` module and `enable` it.

It might be necessary to refresh your web browser to be sure that
newly provided styling is loaded.