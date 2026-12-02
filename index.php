<?php
session_start();
require_once __DIR__ . '/config.php'; // Aqui se reutiliza la conexion PostgreSQL de Supabase.

// Aqui se captura la busqueda sin concatenar texto del usuario dentro del SQL.
$busqueda = isset($_GET['buscar']) ? trim($_GET['buscar']) : '';
$id_cliente_sesion = isset($_SESSION['id_cliente']) ? (int)$_SESSION['id_cliente'] : null;

// Aqui se consulta el catalogo y se obtiene el favorito del usuario que inicio sesion.
$sql = "SELECT h.*, f.id_favorito
        FROM hotel h
        LEFT JOIN favorito f
          ON h.id_hotel = f.id_hotel
         AND f.id_cliente = :id_cliente";
$parametros = [':id_cliente' => $id_cliente_sesion];

if ($busqueda !== '') {
    // ILIKE permite buscar sin distinguir mayusculas y minusculas en PostgreSQL.
    $sql .= " WHERE h.nombre ILIKE :busqueda_nombre OR h.descripcion ILIKE :busqueda_descripcion";
    // Aqui se usan dos parametros distintos porque PDO con prepares nativos no reutiliza el mismo nombre.
    $parametros[':busqueda_nombre'] = '%' . $busqueda . '%';
    $parametros[':busqueda_descripcion'] = '%' . $busqueda . '%';
}
$sql .= " ORDER BY h.id_hotel DESC";
$consulta = $conexion->prepare($sql);
$consulta->execute($parametros);
$resultado = $consulta->fetchAll();

$hoteles_mapa = [];

foreach ($resultado as $hotel) {
    $hoteles_mapa[] = [
        'id' => (int)$hotel['id_hotel'],
        'nombre' => $hotel['nombre'],
        'direccion' => $hotel['direccion'] ?? ''
    ];
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>AGIV Hotels - Home</title>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
      integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY="
      crossorigin="">

    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { display: flex; background-color: #f9f9f9; }

        /* Menú Lateral */
        aside {
            width: 250px;
            height: 100vh;
            background: #222;
            color: white;
            padding: 20px;
            position: fixed;
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        aside h2 { color: #b01c44; font-size: 1.5rem; margin-bottom: 20px; }
        aside a {
            color: white;
            text-decoration: none;
            padding: 10px;
            border-radius: 5px;
            transition: 0.3s;
        }
        aside a:hover { background: #b01c44; padding-left: 20px; }

        /* Contenido Principal */
        main { margin-left: 250px; width: calc(100% - 250px); }

        /* Hero Section */
        .hero {
            height: 24vh;
            background: linear-gradient(rgba(0,0,0,0.4), rgba(0,0,0,0.4)), url('https://images.pexels.com/photos/271624/pexels-photo-271624.jpeg'); 
            background-size: cover;
            background-position: center;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            text-align: center;
        }
        .hero h1 { font-size: 3.5rem; font-family: 'Georgia', serif; font-style: italic; }

        /* ESTILOS DE LA NUEVA BARRA DE BÚSQUEDA */
        .contenedor-busqueda {
            padding: 30px 50px 0 50px;
            display: flex;
            justify-content: center;
        }
        .form-busqueda {
            display: flex;
            width: 100%;
            max-width: 600px;
            gap: 10px;
        }
        .input-busqueda {
            flex-grow: 1;
            padding: 12px 20px;
            font-size: 1rem;
            border: 2px solid #ddd;
            border-radius: 25px;
            outline: none;
            transition: 0.3s;
        }
        .input-busqueda:focus {
            border-color: #b01c44;
            box-shadow: 0 0 8px rgba(176, 28, 68, 0.2);
        }
        .btn-busqueda {
            padding: 12px 25px;
            background-color: #b01c44;
            color: white;
            border: none;
            border-radius: 25px;
            font-weight: bold;
            cursor: pointer;
            transition: 0.3s;
        }
        .btn-busqueda:hover {
            background-color: #8c1435;
        }
        .btn-limpiar {
            padding: 12px 20px;
            background-color: #666;
            color: white;
            text-decoration: none;
            border-radius: 25px;
            font-weight: bold;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            transition: 0.3s;
        }
        .btn-limpiar:hover {
            background-color: #444;
        }

        /* Cuadrícula de Destinos */
        .destinos { padding: 30px 50px 50px 50px; }
        .grid-destinos {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 25px;
            margin-top: 20px;
        }

        
        .card { background: white; border-radius: 8px; overflow: hidden; box-shadow: 0 4px 8px rgba(0,0,0,0.1); display: flex; flex-direction: column; }
        .card img { width: 100%; height: 200px; object-fit: cover; }
        .card-info { padding: 15px; flex-grow: 1; display: flex; flex-direction: column; justify-content: space-between; }
        .card-info h4 { text-transform: uppercase; color: #333; font-size: 1.1rem; }
        .card-info .desc { color: #666; font-size: 0.9rem; margin: 8px 0; font-style: italic; }
        .card-info .cat { color: #ffa500; font-weight: bold; margin-bottom: 5px; }
        .card-info .contacto { color: #777; font-size: 0.8rem; margin-top: 5px; }
        .card-info p.precio { color: #b01c44; font-weight: bold; margin-top: 5px; font-size: 1.1rem; }

        .about, .reviews { padding: 50px; background: white; margin: 20px 50px; border-radius: 10px; }
        .review-item { border-left: 4px solid #b01c44; padding-left: 15px; margin-bottom: 20px; font-style: italic; }
        .user { width: 35px; height: 35px; border-radius: 50%; object-fit: cover; margin-right: 15px; }
        .us { width: 100%; height: 300px; object-fit: cover; border-radius: 10px; margin-top: 20px; }

        /* Icono de Perfil en la esquina superior derecha */
        .perfil-esquina {
            position: absolute;
            top: 20px;
            right: 30px;
            z-index: 100; /* Para que quede por encima del banner hero */
            display: flex;
            align-items: center;
            gap: 10px;
            background: rgba(0, 0, 0, 0.5); /* Un fondo oscuro sutil para que resalte */
            padding: 8px 15px;
            border-radius: 20px;
            text-decoration: none;
            transition: 0.3s;
        }
        .perfil-esquina:hover {
            background: #b01c44;
        }
        .perfil-esquina span {
            color: white;
            font-weight: bold;
            font-size: 0.9rem;
        }
        .perfil-esquina img {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid white;
        }

        /* Botón de favoritos arriba de la tarjeta */
    .btn-fav {
        position: absolute;
        top: 15px;
        right: 15px;
        background: rgba(255, 255, 255, 0.8);
        border: none;
        border-radius: 50%;
        width: 35px;
        height: 35px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
        text-decoration: none;
        cursor: pointer;
        transition: 0.3s;
        box-shadow: 0 2px 5px rgba(0,0,0,0.2);
    }
    .btn-fav:hover {
        transform: scale(1.1);
        background: white;
    }
    /* Asegurar posición relativa en la card para que el botón no vuele */
    .card {
        position: relative; /* <-- Agrega esto si no lo tiene */
    }

    /* --- ESTILOS SOBRE NOSOTROS --- */
.seccion-sobre-nosotros {
    padding: 80px 50px;
    background-color: #ffffff;
    display: flex;
    justify-content: center;
}
.contenedor-sobre-nosotros {
    max-width: 1200px;
    display: flex;
    gap: 50px;
    align-items: center;
}
.contenido-texto {
    flex: 1;
}
.subtitulo-formal {
    color: #b01c44;
    text-transform: uppercase;
    font-weight: bold;
    font-size: 0.9rem;
    letter-spacing: 2px;
    display: block;
    margin-bottom: 10px;
}
.contenido-texto h2 {
    font-family: 'Georgia', serif;
    font-size: 2.5rem;
    color: #222;
    margin-bottom: 25px;
}
.contenido-texto p {
    color: #555;
    font-size: 1.05rem;
    line-height: 1.8;
    margin-bottom: 20px;
    text-align: justify;
}
.contenido-imagen {
    flex: 1;
}
.contenido-imagen img {
    width: 100%;
    height: 400px;
    object-fit: cover;
    border-radius: 12px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
}

/* --- ESTILOS DE RESEÑAS --- */
.seccion-resenas {
    padding: 80px 50px;
    background-color: #f4f6f9; /* Fondo gris tenue para contrastar */
    display: flex;
    justify-content: center;
}
.contenedor-resenas {
    max-width: 1200px;
    width: 100%;
}
.subtitulo-formal-centro {
    color: #b01c44;
    text-transform: uppercase;
    font-weight: bold;
    font-size: 0.9rem;
    letter-spacing: 2px;
    display: block;
    text-align: center;
    margin-bottom: 10px;
}
.titulo-resenas {
    font-family: 'Georgia', serif;
    font-size: 2.3rem;
    color: #222;
    text-align: center;
    margin-bottom: 45px;
}
.grid-resenas {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 30px;
}
.tarjeta-resena {
    background: white;
    padding: 30px;
    border-radius: 8px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.05);
    border-top: 4px solid #b01c44; /* Detalle de color de la marca */
}
.usuario-info {
    display: flex;
    align-items: center;
    gap: 15px;
    margin-bottom: 15px;
}
.usuario-info img {
    width: 45px;
    height: 45px;
    border-radius: 50%;
}
.usuario-info h5 {
    font-size: 1.05rem;
    color: #333;
    margin: 0;
}
.usuario-info .ubicacion {
    font-size: 0.8rem;
    color: #777;
    margin: 0;
}
.estrellas {
    color: #ffa500;
    font-size: 1.1rem;
    margin-bottom: 15px;
}
.comentario {
    color: #555;
    font-size: 0.95rem;
    line-height: 1.6;
    font-style: italic;
}

/* --- RESPONSIVO BÁSICO --- */
@media (max-width: 900px) {
    .contenedor-sobre-nosotros { flex-direction: column; }
    .grid-resenas { grid-template-columns: 1fr; }
}

/* --- MAPA DE HOTELES AGIV --- */
.seccion-mapa {
    padding: 25px 30px 10px;
}

.seccion-mapa h3 {
    color: #333;
    margin-bottom: 8px;
}

.seccion-mapa p {
    color: #777;
    margin-bottom: 18px;
}

#mapa-hoteles {
    width: 100%;
    height: 220px;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 4px 15px rgba(0,0,0,0.12);
    z-index: 1;
}

@media (max-width: 900px) {
    .seccion-mapa {
        padding: 25px 20px;
    }

    #mapa-hoteles {
        height: 340px;
    }
}



    </style>
</head>
<body>

    <aside>
    <h2>AGIV <span>Hotels</span></h2>
    <?php if (isset($_SESSION['id_cliente'])): ?>
        <a href="index.php">Inicio</a>
        <a href="mis_favoritos.php">Mi Lista de Favoritos</a>
        <a href="reserva.php">Hacer Reservación</a>
    <?php else: ?>
        <a href="index.php">Inicio</a>
        <a href="registro.html">Crear Cuenta</a>
        <a href="login.html">Iniciar Sesión</a>
    <?php endif; ?>
    <hr style="border: 0.5px solid #444;">
    <a href="#about">Sobre Nosotros</a>
    <a href="#reviews">Reseñas</a>
</aside>

    <main>

        <?php if (isset($_SESSION['id_cliente'])): ?>
        <a href="perfil.php" class="perfil-esquina">
            <span>Mi Perfil</span>
            <img src="https://cdn-icons-png.flaticon.com/512/9187/9187604.png" alt="Avatar">
        </a>
        <?php else: ?>
            <a href="login.html" class="perfil-esquina">
                <span>Iniciar Sesión</span>
                <img src="https://cdn-icons-png.flaticon.com/512/9187/9187604.png" alt="Avatar Anonymous">
            </a>
        <?php endif; ?>

        <section class="hero">
            <div>
                <h1>Come join us</h1>
                <p>Explora nuestros hoteles exclusivos en tiempo real</p>
            </div>
        </section>
        <a href="buscar_hoteles_externos.php">Buscar hoteles externos</a>

        <section class="contenedor-busqueda">
            <form action="index.php" method="GET" class="form-busqueda">
                <input type="text" 
                       name="buscar" 
                       class="input-busqueda" 
                       placeholder="Busca tu Destino Ideal..." 
                       value="<?php echo htmlspecialchars($busqueda); ?>">
                
                <button type="submit" class="btn-busqueda">Buscar</button>
                
                <?php if (!empty($busqueda)): ?>
                    <a href="index.php" class="btn-limpiar">X</a>
                <?php endif; ?>
            </form>
        </section>

        
        <section class="seccion-mapa">
            <h3>UBICACIÓN DE NUESTROS HOTELES</h3>
            <p>Explora nuestros hoteles ubicados en Lázaro Cárdenas, Michoacán.</p>
            <div id="mapa-hoteles"></div>
        </section>


        <section class="destinos">
            <h3>
                <?php 
                echo !empty($busqueda) 
                    ? "RESULTADOS DE BÚSQUEDA PARA: '" . htmlspecialchars($busqueda) . "'" 
                    : "NUESTROS HOTELES DISPONIBLES"; 
                ?>
            </h3>
            
            <div class="grid-destinos">
                
                <?php
                // Aqui se recorren los hoteles obtenidos con PDO; el contenido visual de cada tarjeta se conserva.
                if (count($resultado) > 0) {
                    foreach ($resultado as $hotel) {
                        // Imágenes estables basadas en el ID, igual que en tu codigo original.
                        $img_id = 271618 + ($hotel['id_hotel'] * 3);
                        $imagen_hotel = "https://images.pexels.com/photos/{$img_id}/pexels-photo-{$img_id}.jpeg";
                        if ($hotel['id_hotel'] % 3 == 0) $imagen_hotel = "https://images.pexels.com/photos/271624/pexels-photo-271624.jpeg";
                        if ($hotel['id_hotel'] % 3 == 1) $imagen_hotel = "https://images.pexels.com/photos/1755288/pexels-photo-1755288.jpeg";
                ?>
                        <div class="card">
                                <!-- BOTÓN DINÁMICO DE FAVORITOS -->
                            <?php if ($id_cliente_sesion !== null): ?>
                                <?php if (!empty($hotel['id_favorito'])): ?>
                                    <!-- Si ya es favorito, muestra corazón rojo y link para quitar -->
                                    <a href="agregar_favorito.php?id_hotel=<?php echo $hotel['id_hotel']; ?>&accion=quitar" class="btn-fav" title="Quitar de favoritos">❤️</a>
                                <?php else: ?>
                                    <!-- Si no es favorito, muestra corazón vacío y link para agregar -->
                                    <a href="agregar_favorito.php?id_hotel=<?php echo $hotel['id_hotel']; ?>&accion=agregar" class="btn-fav" title="Agregar a favoritos">🤍</a>
                                <?php endif; ?>
                            <?php else: ?>
                                <!-- Si no está logueado, lo manda al login si intenta dar clic -->
                                <a href="login.html" class="btn-fav" title="Inicia sesión para agregar a favoritos">🤍</a>
                            <?php endif; ?>

                            <img src="<?php echo $imagen_hotel; ?>" alt="<?php echo htmlspecialchars($hotel['nombre']); ?>">
                            <div class="card-info">
                                <div>
                                    <h4><?php echo htmlspecialchars($hotel['nombre']); ?></h4>
                                    <p class="cat"><?php echo str_repeat("★", (int)($hotel['categoria'] ?? 0)); ?></p>
                                    <p class="desc">"<?php echo htmlspecialchars($hotel['descripcion'] ?? ''); ?>"</p>
                                </div>
                                <div>
                                    <p class="contacto">📍 <?php echo htmlspecialchars($hotel['direccion'] ?? ''); ?></p>
                                    <p class="contacto">📞 <?php echo htmlspecialchars($hotel['telefono'] ?? ''); ?></p>
                                    <p class="precio">DISPONIBLE</p>
                                </div>
                            </div>
                        </div>
                <?php
                    }
                } else {
                    echo "<p style='grid-column: span 3; text-align: center; color: #999; padding: 40px;'>No se encontraron hoteles que coincidan con tu búsqueda.</p>";
                }
                ?>

            </div>
        </section>

        <!-- =================================================== -->
<!-- SECCIÓN: SOBRE NOSOTROS (ORGULLO MEXICANO)          -->
<!-- =================================================== -->
<section id="about" class="seccion-sobre-nosotros">
    <div class="contenedor-sobre-nosotros">
        <div class="contenido-texto">
            <span class="subtitulo-formal">Nuestra Identidad</span>
            <h2>Hospitalidad con Raíces, Excelencia con Orgullo</h2>
            <p>
                En <strong>AGIV Hotels</strong>, nos enorgullece ser una empresa 100% mexicana, nacida de la pasión por nuestra tierra, la riqueza de nuestra cultura y el deseo inquebrantable de mostrar al mundo el verdadero significado de la hospitalidad. Cada uno de nuestros desarrollos tecnológicos y destinos está diseñado para honrar la calidez que nos caracteriza como nación, fusionando el servicio de clase mundial con el corazón y el alma de México.
            </p>
            <p>
                Creemos firmemente que viajar no es solo cambiar de coordenadas, sino conectar con la esencia de un lugar. Por ello, desde nuestras oficinas centrales hasta cada rincón de nuestras plataformas digitales, trabajamos con el talento y la calidez de manos mexicanas para ofrecerte una experiencia de reserva segura, ágil y transparente. Somos herederos de una tradición de servicio legendaria y llevamos con honor el compromiso de superar las expectativas de cada huésped que confía en nosotros.
            </p>
        </div>
        <div class="contenido-imagen">
            <!-- Imagen elegante que represente arquitectura u hospitalidad mexicana de alto nivel -->
            <img src="https://images.pexels.com/photos/1005456/pexels-photo-1005456.jpeg" alt="Orgullo Mexicano AGIV">
        </div>
    </div>
</section>

<!-- =================================================== -->
<!-- SECCIÓN: OPINIONES Y RESEÑAS DE USUARIOS            -->
<!-- =================================================== -->
<section id="reviews" class="seccion-resenas">
    <div class="contenedor-resenas">
        <span class="subtitulo-formal-centro">Experiencias AGIV</span>
        <h3 class="titulo-resenas">Lo que nuestros huéspedes opinan</h3>
        
        <div class="grid-resenas">
            <!-- Reseña 1 -->
            <div class="tarjeta-resena">
                <div class="usuario-info">
                    <img src="https://cdn-icons-png.flaticon.com/512/3135/3135715.png" alt="Usuario">
                    <div>
                        <h5>Carlos Mendoza</h5>
                        <p class="ubicacion">CDMX, México</p>
                    </div>
                </div>
                <div class="estrellas">★★★★★</div>
                <p class="comentario">
                    "Excelente servicio de reservación. La plataforma es súper intuitiva y el proceso de búsqueda fue rapidísimo. Da gusto ver software de gran calidad hecho orgullosamente en México."
                </p>
            </div>

            <!-- Reseña 2 -->
            <div class="tarjeta-resena">
                <div class="usuario-info">
                    <img src="https://cdn-icons-png.flaticon.com/512/219/219969.png" alt="Usuario">
                    <div>
                        <h5>Sofía Rodriguez</h5>
                        <p class="ubicacion">Guadalajara, Jal.</p>
                    </div>
                </div>
                <div class="estrellas">★★★★★</div>
                <p class="comentario">
                    "ta bueno jeje"
                </p>
            </div>

            <!-- Reseña 3 -->
            <div class="tarjeta-resena">
                <div class="usuario-info">
                    <img src="https://cdn-icons-png.flaticon.com/512/3135/3135768.png" alt="Usuario">
                    <div>
                        <h5>Alejandro Silva</h5>
                        <p class="ubicacion">Monterrey, N.L.</p>
                    </div>
                </div>
                <div class="estrellas">★★★★☆</div>
                <p class="comentario">
                    "Un sistema de reservación impecable. La seguridad que transmiten sus módulos y el trato formal que ofrecen te hace sentir el verdadero cobijo y calidez de nuestra gente."
                </p>
            </div>
        </div>
    </div>
</section>
    </main>


<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
        integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo="
        crossorigin=""></script>

<script>
    // Hoteles obtenidos desde Supabase mediante PHP.
    const hoteles = <?php echo json_encode(
        $hoteles_mapa,
        JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
    ); ?>;

    // Centro aproximado de Lázaro Cárdenas, Michoacán.
    const centro = [17.958, -102.2];

    // Crear el mapa.
    const mapa = L.map('mapa-hoteles').setView(centro, 13);

    // Cargar los mapas de OpenStreetMap.
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
    }).addTo(mapa);

    // Generar ubicaciones ilustrativas para cada hotel.
    function obtenerUbicacion(indice) {
        const angulo = indice * 2.399963229728653;
        const radio = 0.003 + 0.0025 * Math.sqrt(indice + 1);

        return [
            centro[0] + Math.sin(angulo) * radio,
            centro[1] + Math.cos(angulo) * radio * 1.15
        ];
    }

    // Crear un marcador por cada hotel.
    hoteles.forEach((hotel, indice) => {
        const ubicacion = obtenerUbicacion(indice);

        const marcador = L.marker(ubicacion).addTo(mapa);

        // Mostrar información del hotel al pulsar el marcador.
        const contenido = document.createElement('div');

        const nombre = document.createElement('strong');
        nombre.textContent = hotel.nombre;

        const direccion = document.createElement('p');
        direccion.textContent = hotel.direccion || 'Dirección no registrada';
        direccion.style.margin = '5px 0 0';

        contenido.appendChild(nombre);
        contenido.appendChild(direccion);

        marcador.bindPopup(contenido);
    });
</script>
</body>
</html>


