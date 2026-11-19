<!-- ./html/about.php -->



<p>
    <span class="newthought">Plain Old Text is a free archive</span> of historical sources,
    transcribed as plain text.
</p>

<p>
    Most of the material comes from the primary sources used by Victor Azmanov in his
    essays.<?= sn('Many of the British newspaper articles were used in Azmanov 2026, “The Nebular Hypothesis and the Mid-Victorian Press (1844–1846)” (unpublished essay, Utrecht University), <a href="https://essays.vjbe.net/nebular">essays.vjbe.net/nebular</a>.') ?><?= sn('The preface to Alexis of Piedmont’s <em>Secrets</em> appears in Azmanov 2026, “Hands-on History: Benefits and Drawbacks” (unpublished essay, Utrecht University), <a href="https://essays.vjbe.net/hands-on">essays.vjbe.net/hands-on</a>.') ?>
</p>

<p>
    Every transcription comes with scans of, or links to, the original pages, a link back to the digital source, and a Chicago-style
    citation,<?= sn('Following the newspaper and magazine examples in the <em>Chicago Manual of Style</em> citation quick guide, <a href="https://www.chicagomanualofstyle.org/tools_citationguide/citation-guide-1.html#cg-news">chicagomanualofstyle.org</a>.') ?> so you can check the text against the page it came from and use it in your own work.
</p>

<p>
    We welcome metadata corrections and new contributions. Either email the author
    or make a pull request on our GitHub
    repository.<?= sn('Email: <a href="mailto:plainoldtext@vjbe.net">plainoldtext@vjbe.net</a>. GitHub: <a href="' . h($github_repo) . '">' . h(preg_replace('#^https://#', '', $github_repo)) . '</a>.') ?>
</p>

<nav aria-label="Contents">
    <ul class="toc">
        <li><a href="#why-plain-text">Why plain text?</a></li>
        <li><a href="#already-transcribed">Why host texts that are already transcribed elsewhere?</a></li>
        <li><a href="#someone-elses-job">Isn't this someone else's job?</a></li>
        <li><a href="#copyright">Is this copyright infringement?</a></li>
        <li><a href="#why-did-you-make-old-text">Why did you make Plain Old Text?</a></li>
        <li><a href="#talk">Verifiability and Pointability: The Two Problems with References</a></li>
        <li><a href="#our-sources">See also</a></li>
    </ul>
</nav>

<h1 id="why-plain-text">Why plain text?</h1>
<p>
    Primary sources are the bricks of a historical argument. Quoting them well takes sensitivity
    and attention to context, so historians have to go back to their sources often, and be able to
    search them quickly (with Ctrl+F). History is also a collective enterprise: historians should be
    able to send a source to a colleague and ask for help in interpreting it.
</p>
<p>
    All of this is very difficult when a source is only available as a grainy scan or image. This
    site aims to fix that, one source at a time. We chose plain
    text because it is an open, portable file format that is likely to survive many decades into the
    future, unlike proprietary formats such as
    .docx.<?= sn('Technically we use Markdown rather than plain text, but Markdown is plain text with a few light conventions for headings and emphasis, and it reads fine as it is.') ?>
</p>

<h1 id="someone-elses-job">Isn't this someone else's job?</h1>
<p>
    Why should a historian deal with transcription and hosting? Isn't this the job of publishers?
</p>
<p>
    This site does not try to compete with the large newspaper archives on the number of sources.
    It aims for quality instead: every article comes with an accurate citation. The person best placed to do this work is
    precisely the historian who is using these sources in their own research.
</p>

<h1 id="already-transcribed">Why host texts that are already transcribed elsewhere?</h1>
<p>
    Some of our texts already have good transcriptions elsewhere, for instance on Wikisource. We
    host them anyway, not because those transcriptions are bad, but because we prefer reading
    them here. Set in ET Book on the Tufte CSS book layout,<?= sn('ET Book is the typeface Edward Tufte commissioned for his books; Tufte CSS, by Dave Liepmann, brings their layout to the web, sidenotes included. <a href="https://edwardtufte.github.io/tufte-css/">edwardtufte.github.io/tufte-css</a>.') ?>
    a text looks a little like the pamphlet or newspaper it was first printed in, more so
    than on a general-purpose wiki page. We always credit the transcription we started from.
</p>

<h1 id="copyright">Is this copyright infringement?</h1>
<p>
    No. We only transcribe texts that are in the public domain.
</p>

<h1 id="why-did-you-make-old-text">Why did you make Plain Old Text?</h1>
<p>The project began, under the name Old News, out of frustration while
    reading a history of 19th-century science that leans heavily on
    newspaper articles but leaves the reader to hunt down the original pages
    on platforms like The British Newspaper Archive. Since the texts are in
    the public domain, it seemed a small effort to transcribe them and host
    them somewhere easy to read and reference. The archive has grown since
    then, and so has its scope, hence the new name.</p>

<h1 id="talk">Verifiability and Pointability: The Two Problems with References</h1>
<p>
    On 23 October 2026, Victor Azmanov gave a talk about Plain Old Text at the Centre for Digital Humanities.<?= sn('The talk was originally called <em>Two Problems with Footnotes</em>. Thanks to Albena Azmanova for pointing out that “references” is the better word.') ?>
    The recording and the slides are linked below.
</p>
<figure class="about-video">
    <video controls preload="metadata" playsinline src="https://video.vjbe.net/2026-10-24-cdh.mp4#t=0.1">
        Your browser can't play this video. <a href="https://video.vjbe.net/2026-10-24-cdh.mp4">Download it instead</a>.
    </video>
</figure>
<ul class="links">
    <li><a href="https://video.vjbe.net/2026-10-24-cdh.mp4">Recording of the talk (MP4)</a></li>
    <li><a href="https://drive.vjbe.net/2026-10-22-cdh-slides-v5.pdf">Slides of the talk (PDF)</a></li>
</ul>

<h1 id="our-sources">See also</h1>
<p>Some good archives of scanned newspaper articles:</p>
<ul>
    <li>Delpher, Dutch historical newspapers, books and journals:
        <em>https://www.delpher.nl/</em>
    </li>
    <li>Gallica, the digital library of the Bibliothèque nationale de France:
        <em>https://gallica.bnf.fr/</em>
    </li>
    <li>Gale, research databases and primary source archives:
        <em>https://www.gale.com/</em>
    </li>
    <li>The British Newspaper Archive, British and Irish newspapers:
        <em>https://www.britishnewspaperarchive.co.uk/</em>
    </li>
    <li>The Spectator Archive, every issue of <span style="font-style: normal">The Spectator</span> since 1828:
        <em>https://archive.spectator.co.uk/</em>
    </li>
</ul>
<p>Projects similar in spirit:</p>
<ul>
    <li>The Internet Classics Archive, Greek and Roman classics in plain text:
        <em>https://classics.mit.edu/</em>
    </li>
    <li>EEBO-TCP, the Text Creation Partnership’s keyboarded transcriptions of early English books, free under CC0:
        <em>https://textcreationpartnership.org/</em>
    </li>
    <li>Internet Archive, a library of digitised books, media and web pages:
        <em>https://archive.org/</em>
    </li>
    <li>Wikidata, a free and open knowledge base:
        <em>https://www.wikidata.org/</em>
    </li>
    <li>IIIF, open standards for sharing scanned images between archives:
        <em>https://iiif.io/</em>
    </li>
    <li>Alciato at Glasgow, Alciato’s <span style="font-style: normal">Emblemata</span> with transcriptions and translations:
        <em>https://www.emblems.arts.gla.ac.uk/alciato/contents.php?id=A31a</em>
    </li>
    <li>Furnace and Fugue, a digital edition of Michael Maier’s <span style="font-style: normal">Atalanta fugiens</span> (1618):
        <em>https://www.furnaceandfugue.org/atalanta-fugiens/</em>
    </li>
</ul>