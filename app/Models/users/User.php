<?php

namespace App\Models\users;

use App\Traits\FormatTrait;
use Exception;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Model
{
    use HasApiTokens, Notifiable, FormatTrait;

    protected $connection = 'usuarios';
    protected $table = 'usuarios';

    // Método para cambiar la conexión y generar el token
    public function createTokenWithDefaultConnection(string $name, array $abilities = ['*'])
    {
        // Cambiar temporalmente la conexión a la predeterminada
        $this->setConnection(config('database.default'));

        // Generar el token usando Sanctum
        $token = $this->createToken($name, $abilities);

        // Restaurar la conexión original
        $this->setConnection('usuarios');

        return $token;
    }

    public function findUserforLogin(string $user, string $password): array
    {
        $query = self::query()
            ->select('usuarios.id', 'usuarios.id_oficina', 'usuarios.nombre', 'oficinas.oficina', 'usuarios.id_departamento')
            ->leftJoin('oficinas', 'oficinas.id', '=', 'usuarios.id_oficina')
            ->where([
                ['usuarios.login', '=', $user],
                ['usuarios.clave', '=', hash('sha256', $password . 'sidetours971283900admin', false)]
            ]);

        // Ejecuta la consulta
        $userRecord = $query->first();

        if (!$userRecord) {
            throw new Exception('El usuario y contraseña no son correctos', 401);
        }
        // var_dump($userRecord->id_oficina);

        return [
            'login' => true,
            'oficinaName' => $userRecord->oficina,
            'userId' => (int)$userRecord->id,
            'userName' => $userRecord->nombre,
            'oficinaId' => $userRecord->id_oficina,
            'id_departamento' => $userRecord->id_departamento,

        ];
    }

    public function oficina()
    {
        return $this->belongsTo(\App\Models\offices\Office::class, 'id_oficina', 'id');
    }

    // Obtiene usuarios y sus oficinas
    public function fetchAllUsersFromAndromeda(): array
    {
        $usuarios = self::query()
            ->with('oficina')
            ->get();

        return $usuarios->map(function ($usuario) {
            return [
                'usuario_id' => $usuario->id,
                'login' => $usuario->login,
                'nombre' => $usuario->nombre,
                'id_oficina' => $usuario->id_oficina,
                'tipo_usuario' => $usuario->tipo_usuario,
                'id_departamento' => $usuario->id_departamento,
                'aeropuerto' => $usuario->aeropuerto,
                'oficina_id' => $usuario->oficina->id ?? null,
                'oficina_nombre' => $usuario->oficina->oficina ?? null,
                'oficina_zona_as400' => $usuario->oficina->id_viest_zn2 ?? null,
                'oficina_codigo' => $usuario->oficina->codigo ?? null,
            ];
        })->toArray();
    }
    // Comprobar si usuarios de andromeda estan autenticados
    public function fetchAndromedaUserAuthentication(string $nameUser, string $passwordUser)
    {
        $userResponse = self::query()
            ->where('login', $nameUser)
            ->where('clave', $passwordUser)
            ->get()
            ->toArray();

        return $this->prepareArrayForJson($userResponse);
    }
}
