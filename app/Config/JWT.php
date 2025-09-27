<?php 
namespace Config;

use CodeIgniter\Config\BaseConfig;

class JWT extends BaseConfig
{
    public string $key = 'Mdsohelranacse'; // এটা secure রাখো
    public string $algo = 'HS256';
    public int $expiry = 3600; // 1 hour
}
