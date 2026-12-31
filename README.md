# googleMap

MODX output modifier accepts a street address and returns a url for a Google Maps static map image.

## Parameters:

```
w - default: 435
h - default: 300
z - default: 16
sensor (1 or 0) - default: 0
marker (1 or 0) - default: 1
key - Google Maps API v3 Key, note that static maps must be enabled
```
## Output Modifier Example:

```
<img src="[[*tvAddress:googleMap=`w=425,h=300,z=16,key=xxxxxxxxxxx,sensor=0,marker=1`]]" />
```

## Snippet Example:

```
<img src="[[googleMap? &address=`[[*tvAddress]]` &key=`xxxxxxxxxxx` &w=`425` &h=`300` &z=`16` &marker=`1` &sensor=`0`]]" />
```

`address` is the only REQUIRED variable, you may also set the system setting `googlemap.api_key` as a default so you do not need to pass through a Google API key to the snippet every time

With no key in the tag or the settings, Google will not show the map, and the MODX error log says which setting to fill in.

Needs MODX 2.8.10 or newer, or MODX 3, and PHP 7.4 or newer.

## Building a package

GitHub Actions builds the package and tests it on MODX 2.8 and 3, on every pull request and every push to `master`. Download `package` from the run's page and unzip it to get the `.transport.zip`. To install it, upload that file in the MODX manager under Extras > Installer.

To build one by hand, with any MODX 2.8 site:

```
php _build/build.php /path/to/modx
```

The version number is in `_build/build.config.php`.

Contributors: Jason Carney, Josh Curtis, Jonathan Haslett
