<?php
/* The tags to try and what each must give. The published version must give exactly the same address every time. */
return array(
    'prepare' => function ($modx, $site) {
        $page = $modx->newObject('modResource');
        $page->fromArray(array('pagetitle' => 'Map', 'alias' => 'map', 'published' => 1, 'template' => 0, 'introtext' => '1 Smith St, Darwin', 'content' =>
            '<img src="[[*introtext:googleMap=`key=abc`]]"> <img src="[[!googleMap? &address=`[[*introtext]]` &key=`abc` &marker=`0`]]">'));
        $page->save();
        return array('page' => $page->get('id'));
    },

    'pages' => function ($ids) {
        $map = '<img src="https://maps.googleapis.com/maps/api/staticmap?center=1+Smith+St%2C+Darwin&amp;size=435x300&amp;zoom=16';
        return array(
            'two maps in one page' => array('id' => $ids['page'], 'has' => array(
                $map . '&amp;markers=1+Smith+St%2C+Darwin&amp;sensor=false&amp;key=abc">',
                $map . '&amp;sensor=false&amp;key=abc">',
            )),
        );
    },

    'cases' => function ($ids) {
        $address = '1 Smith St, Darwin';
        $url = function ($size, $zoom, $marker, $sensor, $key, $place = '1+Smith+St%2C+Darwin') {
            return 'https://maps.googleapis.com/maps/api/staticmap?center=' . $place . '&amp;size=' . $size . '&amp;zoom=' . $zoom
                . ($marker ? '&amp;markers=' . $place : '') . '&amp;sensor=' . $sensor . '&amp;key=' . $key;
        };
        $usual = $url('435x300', 16, true, 'false', 'abc');
        $cases = array();

        /* options => what they must give: each one as an output modifier and as a snippet */
        $calls = array(
            'key=abc' => $usual,
            'w=425,h=200,z=12,key=abc,sensor=1,marker=0' => $url('425x200', 12, false, 'true', 'abc'),
            'w=425,h=300,z=16,key=abc,sensor=0,marker=1' => $url('425x300', 16, true, 'false', 'abc'),
            'marker=0,key=abc' => $url('435x300', 16, false, 'false', 'abc'),
            'marker=,key=abc' => $url('435x300', 16, false, 'false', 'abc'),
            'sensor=,key=abc' => $usual,
            'w=,key=abc' => $url('x300', 16, true, 'false', 'abc'),
            'w=0,key=abc' => $url('0x300', 16, true, 'false', 'abc'),
            'w=4 5,key=a&b' => $url('4+5x300', 16, true, 'false', 'a%26b'),
            'other=1,key=abc' => $usual,
        );
        foreach ($calls as $options => $expect) {
            $tag = '[[!googleMap? &address=`[[+a]]`';
            foreach (explode(',', $options) as $option) {
                $tag .= ' &' . preg_replace('/=(.*)$/', '=`$1`', $option);
            }
            $cases[$options . ' as output modifier'] = array('tag' => '[[!+a:googleMap=`' . $options . '`]]', 'placeholders' => array('a' => $address), 'expect' => $expect);
            $cases[$options . ' as snippet'] = array('tag' => $tag . ']]', 'placeholders' => array('a' => $address), 'expect' => $expect);
        }

        $a = array('a' => $address);
        $key = array('googlemap.api_key' => 'abc');
        $missing = 'googleMap Error: Missing Required Option: address';
        $no_key = '\[googleMap\].*googlemap\.api_key system setting';
        return $cases + array(
            /* where the key comes from */
            'key from the settings, as output modifier' => array('tag' => '[[!+a:googleMap]]', 'settings' => $key, 'placeholders' => $a, 'expect' => $usual),
            'key from the settings, as snippet' => array('tag' => '[[!googleMap? &address=`[[+a]]`]]', 'settings' => $key, 'placeholders' => $a, 'expect' => $usual),
            'key from the older setting' => array('tag' => '[[!+a:googleMap]]', 'settings' => array('google_api_key' => 'abc'), 'placeholders' => $a, 'expect' => $usual),
            'the newer setting comes first' => array('tag' => '[[!+a:googleMap]]', 'settings' => $key + array('google_api_key' => 'old'), 'placeholders' => $a, 'expect' => $usual),
            'a key in the tag comes first' => array('tag' => '[[!+a:googleMap=`key=mine`]]', 'settings' => $key, 'placeholders' => $a, 'expect' => $url('435x300', 16, true, 'false', 'mine')),
            'a blank key in the tag uses the settings' => array('tag' => '[[!googleMap? &address=`[[+a]]` &key=``]]', 'settings' => $key, 'placeholders' => $a, 'expect' => $usual),
            'no key, as output modifier' => array('tag' => '[[!+a:googleMap]]', 'placeholders' => $a, 'expect' => $url('435x300', 16, true, 'false', ''), 'logs' => $no_key),
            'no key, as snippet' => array('tag' => '[[!googleMap? &address=`[[+a]]`]]', 'placeholders' => $a, 'expect' => $url('435x300', 16, true, 'false', ''), 'logs' => $no_key),

            /* options without a value */
            'marker without a value' => array('tag' => '[[!+a:googleMap=`marker`]]', 'settings' => $key, 'placeholders' => $a, 'expect' => $url('435x300', 16, false, 'false', 'abc')),
            'sensor without a value' => array('tag' => '[[!+a:googleMap=`sensor`]]', 'settings' => $key, 'placeholders' => $a, 'expect' => $usual),
            'width without a value' => array('tag' => '[[!+a:googleMap=`w,h=200`]]', 'settings' => $key, 'placeholders' => $a, 'expect' => $url('x200', 16, true, 'false', 'abc')),
            'key without a value' => array('tag' => '[[!+a:googleMap=`key`]]', 'settings' => $key, 'placeholders' => $a, 'expect' => $usual),
            'a comma at the end' => array('tag' => '[[!+a:googleMap=`w=425,`]]', 'settings' => $key, 'placeholders' => $a, 'expect' => $url('425x300', 16, true, 'false', 'abc')),

            /* addresses */
            'accents, & and quotes' => array('tag' => '[[!+a:googleMap=`key=abc`]]', 'placeholders' => array('a' => "Caf\xc3\xa9 & \"Bar\""), 'expect' => $url('435x300', 16, true, 'false', 'abc', 'Caf%C3%A9+%26+%22Bar%22')),
            'latitude and longitude' => array('tag' => '[[!+a:googleMap=`key=abc`]]', 'placeholders' => array('a' => '-12.46,130.84'), 'expect' => $url('435x300', 16, true, 'false', 'abc', '-12.46%2C130.84')),
            'an address of zero' => array('tag' => '[[!+a:googleMap=`key=abc`]]', 'placeholders' => array('a' => '0'), 'expect' => $url('435x300', 16, true, 'false', 'abc', '0')),
            'blank address, as output modifier' => array('tag' => '[[!+a:googleMap=`key=abc`]]', 'placeholders' => array('a' => ''), 'expect' => $missing),
            'blank address, as snippet' => array('tag' => '[[!googleMap? &address=`` &key=`abc`]]', 'expect' => $missing),
            'nothing given' => array('tag' => '[[!googleMap]]', 'expect' => $missing),
            'two calls' => array('tag' => '[[!+a:googleMap=`w=1,z=2`]] [[!+a:googleMap]]', 'settings' => $key, 'placeholders' => $a, 'expect' => $url('1x300', 2, true, 'false', 'abc') . ' ' . $usual),
        );
    },
);
