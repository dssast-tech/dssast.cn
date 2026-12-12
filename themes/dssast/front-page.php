<?php
get_header(null, ['overlay' => true]);
$announcements = dssast_home_feed( 'announcements', 5 );
$news = dssast_home_feed( 'news', 3 );
$announcements_url = dssast_editorial_url( 'announcements' );
$news_url = dssast_editorial_url( 'news' );
$events = dssast_events_query( 3 );
?>

<main class="front-page">
  <section id="hero">
    <div class="hero-container">
      <h1 class="hero-title" aria-label="DSSAST">
        <svg class="hero-svg" viewBox="0 0 1000 180" aria-hidden="true">
          <defs>
            <radialGradient id="orb-a" cx="35%" cy="30%" r="75%">
              <stop offset="0%" stop-color="#224389" />
              <stop offset="100%" stop-color="#20296e" />
            </radialGradient>

            <radialGradient id="orb-b" cx="35%" cy="30%" r="75%">
              <stop offset="0%" stop-color="#2782c2" />
              <stop offset="100%" stop-color="#1b60a3" />
            </radialGradient>

            <radialGradient id="orb-c" cx="35%" cy="30%" r="75%">
              <stop offset="0%" stop-color="#37a9e0" />
              <stop offset="100%" stop-color="#227ebc" />
            </radialGradient>

            <mask id="hero-text-mask" maskUnits="userSpaceOnUse" x="0" y="0" width="1000" height="180">
              <text class="hero-text" x="500" y="95" text-anchor="middle" dominant-baseline="central" fill="#fff">
                笃实书院学生科协
              </text>
            </mask>
          </defs>

          <g mask="url(#hero-text-mask)">
            <rect width="1000" height="180" fill="#1b60a3" />
            <g x-data="heroOrbs({ count: 100, w: 1000, h: 180 })"></g>
          </g>
        </svg>
      </h1>
    </div>
    <div class="hero-mask"></div>
  </section>

  <section id="departments">
    <h2>部门组成</h2>
    <department-container>
      <department-card>
        <div aria-hidden="true">COMPETITIONS</div>
        <h3>赛事部</h3>
        <p>
          策划运营书院品牌科创赛事与论坛，统筹校内外竞赛的联络与组织。
        </p>
      </department-card>
      <department-card>
        <div aria-hidden="true">ACADEMICS</div>
        <h3>学术部</h3>
        <p>
          策划主办 Diversity-Talk 微沙龙与 Diversity-Day 学术节，组织师生学术交流。
        </p>
      </department-card>
      <department-card>
        <div aria-hidden="true">TECHNOLOGY</div>
        <h3>技术部</h3>
        <p>
          承担官网开发运维、THUAI 开发及院系信息化支持，组织技术分享与寒培&暑培。
        </p>
      </department-card>
      <department-card>
        <div aria-hidden="true">OPERATIONS</div>
        <h3>常务部</h3>
        <p>
          推进项目管理、文档记录、物料制作与团建，维护运行流程并协调跨部门事务。
        </p>
      </department-card>
    </department-container>
  </section>

  <section id="announcements" aria-labelledby="announcements-heading">
    <header>
      <h2 id="announcements-heading">最新公告</h2>
      <a href="<?php echo esc_url( $announcements_url ); ?>">查看全部</a>
    </header>
    <?php if ( $announcements ) : ?>
      <ol role="list">
        <?php foreach ( $announcements as $entry ) : ?>
          <li>
            <article>
              <a href="<?php echo esc_url( $entry['url'] ); ?>" aria-labelledby="<?php echo esc_attr( 'announcement-title-' . $entry['id'] ); ?>">
                <time datetime="<?php echo esc_attr( $entry['date_iso'] ); ?>">
                  <span><?php echo esc_html( $entry['month_day'] ); ?></span>
                  <span><?php echo esc_html( $entry['year'] ); ?></span>
                </time>
                <div>
                  <h3 id="<?php echo esc_attr( 'announcement-title-' . $entry['id'] ); ?>">
                    <span><?php echo esc_html( $entry['title'] ); ?></span>
                    <?php if ( $entry['is_recent'] ) : ?><span>新</span><?php endif; ?>
                  </h3>
                  <?php if ( $entry['summary'] ) : ?><p><?php echo esc_html( $entry['summary'] ); ?></p><?php endif; ?>
                </div>
                <span>阅读全文</span>
              </a>
            </article>
          </li>
        <?php endforeach; ?>
      </ol>
    <?php else : ?>
      <p data-empty>暂无公告</p>
    <?php endif; ?>
  </section>

  <section id="news" aria-labelledby="news-heading">
    <header>
      <h2 id="news-heading">新闻一览</h2>
      <a href="<?php echo esc_url( $news_url ); ?>">查看全部</a>
    </header>
    <?php if ( $news ) : ?>
      <news-container data-count="<?php echo esc_attr( count( $news ) ); ?>">
        <?php foreach ( $news as $entry ) :
          $cover_html = $entry['image_id']
            ? wp_get_attachment_image( $entry['image_id'], 'large', false, array( 'loading' => 'lazy', 'decoding' => 'async', 'sizes' => '(max-width: 640px) 100vw, (max-width: 1000px) 50vw, 45vw' ) )
            : '';
          ?>
          <news-card role="article">
            <a href="<?php echo esc_url( $entry['url'] ); ?>" aria-labelledby="<?php echo esc_attr( 'news-title-' . $entry['id'] ); ?>">
              <news-cover>
                <?php if ( $cover_html ) : ?>
                  <?php echo $cover_html; ?>
                <?php else : ?>
                  <news-art aria-hidden="true">
                    <span>DSSAST</span>
                    <svg viewBox="0 0 600 340" fill="none">
                      <path d="M0 85h600M0 170h600M0 255h600M100 0v340M200 0v340M300 0v340M400 0v340M500 0v340"/>
                      <g transform="rotate(-28 410 175)">
                        <ellipse cx="410" cy="175" rx="140" ry="60"/>
                        <ellipse cx="410" cy="175" rx="140" ry="60" transform="rotate(45 410 175)"/>
                        <ellipse cx="410" cy="175" rx="140" ry="60" transform="rotate(90 410 175)"/>
                        <ellipse cx="410" cy="175" rx="140" ry="60" transform="rotate(135 410 175)"/>
                        <circle cx="410" cy="175" r="47"/>
                      </g>
                    </svg>
                    <span>让探索发生</span>
                  </news-art>
                <?php endif; ?>
              </news-cover>
              <news-copy>
                <div><span>科协动态</span><time datetime="<?php echo esc_attr( $entry['date_iso'] ); ?>"><?php echo esc_html( $entry['date'] ); ?></time></div>
                <h3 id="<?php echo esc_attr( 'news-title-' . $entry['id'] ); ?>"><span><?php echo esc_html( $entry['title'] ); ?></span></h3>
                <?php if ( $entry['summary'] ) : ?><p><?php echo esc_html( $entry['summary'] ); ?></p><?php endif; ?>
                <span>阅读全文</span>
              </news-copy>
            </a>
          </news-card>
        <?php endforeach; ?>
      </news-container>
    <?php else : ?>
      <p data-empty>暂无新闻</p>
    <?php endif; ?>
  </section>

  <section id="events" aria-labelledby="events-heading">
    <header>
      <h2 id="events-heading">赛事介绍</h2>
      <a href="<?php echo esc_url( dssast_events_url() ); ?>">查看全部</a>
    </header>
    <?php if ( $events && $events->have_posts() ) : ?>
      <event-container>
        <?php foreach ( $events->posts as $event_post ) : ?>
          <?php get_template_part( 'template-parts/event-card', null, array( 'post' => $event_post ) ); ?>
        <?php endforeach; ?>
      </event-container>
    <?php else : ?>
      <p data-empty>暂无赛事</p>
    <?php endif; ?>
  </section>
  <section aria-labelledby="mailbox-home-heading">
    <div class="mailbox-home">
      <div><h2 id="mailbox-home-heading">科协信箱</h2><p>想法、建议或疑问，匿名告诉我们。也来看看科协的公开答复。</p></div>
      <a href="<?php echo esc_url( home_url( '/mailbox/' ) ); ?>">写信与查看答复</a>
    </div>
  </section>
</main>

<?php get_footer(); ?>
