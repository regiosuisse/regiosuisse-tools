<?php

namespace App\Controller;

use App\Entity\Contact;
use App\Entity\Education;
use App\Entity\Event;
use App\Entity\FinancialSupport;
use App\Entity\Job;
use App\Entity\Project;
use Doctrine\ORM\EntityManagerInterface;
use League\CommonMark\GithubFlavoredMarkdownConverter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/embed', name: 'embed_')]
class EmbedController extends AbstractController
{

    #[Route('/projects/documentation.html', name: 'projects_documentation')]
    public function projectsDocumentation(string $host, string $instanceId): Response
    {
        $converter = new GithubFlavoredMarkdownConverter([
            'html_input' => 'strip',
            'allow_unsafe_links' => true,
        ]);
        $markdown = file_get_contents(__DIR__.'/../../documentation/projects-embed.md');
        $markdown = str_replace('%HOST%', $host, $markdown);
        $markdown = str_replace('%INSTANCE_ID%', $instanceId, $markdown);

        return $this->render('embed/documentation.html.twig', [
            'title' => $instanceId.'Projects Documentation',
            'documentation' => $converter->convert($markdown),
        ]);
    }

    #[Route('/iframe/projects-{_locale}.html', name: 'iframe_projects')]
    public function iframeProjects(): Response
    {
        return $this->render('embed/iframe/projects.html.twig', []);
    }

    #[Route('/static/projects/{id}-{_locale}.html', name: 'static_project')]
    public function staticProject(Request $request, EntityManagerInterface $em): Response
    {
        $project = $em->getRepository(Project::class)->find($request->attributes->get('id'));

        if(!$project || !$project->getIsPublic()) {
            throw $this->createNotFoundException();
        }

        return $this->render('embed/static/project.html.twig', [
            'project' => $project,
        ]);
    }

    #[Route('/static/projects/{id}-{_locale}/meta.html', name: 'static_project_meta')]
    public function staticProjectMeta(Request $request, EntityManagerInterface $em): Response
    {
        $project = $em->getRepository(Project::class)->find($request->attributes->get('id'));

        if(!$project || !$project->getIsPublic()) {
            throw $this->createNotFoundException();
        }

        return $this->render('embed/static/project-meta.html.twig', [
            'project' => $project,
        ]);
    }

    #[Route('/project-collection/documentation.html', name: 'project_collection_documentation')]
    public function projectCollectionDocumentation(string $host, string $instanceId): Response
    {
        $converter = new GithubFlavoredMarkdownConverter([
            'html_input' => 'strip',
            'allow_unsafe_links' => true,
        ]);
        $markdown = file_get_contents(__DIR__.'/../../documentation/project-collection-embed.md');
        $markdown = str_replace('%HOST%', $host, $markdown);
        $markdown = str_replace('%INSTANCE_ID%', $instanceId, $markdown);

        return $this->render('embed/documentation.html.twig', [
            'title' => $instanceId.'Project Collection Documentation',
            'documentation' => $converter->convert($markdown),
        ]);
    }

    #[Route('/iframe/project-collection/{collectionId}-{_locale}.html', name: 'iframe_project_collection')]
    public function iframeProjectCollection(): Response
    {
        return $this->render('embed/iframe/project-collection.html.twig', []);
    }

    #[Route('/events/documentation.html', name: 'events_documentation')]
    public function eventsDocumentation(string $host, string $instanceId): Response
    {
        $converter = new GithubFlavoredMarkdownConverter([
            'html_input' => 'strip',
            'allow_unsafe_links' => true,
        ]);
        $markdown = file_get_contents(__DIR__.'/../../documentation/events-embed.md');
        $markdown = str_replace('%HOST%', $host, $markdown);
        $markdown = str_replace('%INSTANCE_ID%', $instanceId, $markdown);

        return $this->render('embed/documentation.html.twig', [
            'title' => $instanceId.'Events Documentation',
            'documentation' => $converter->convert($markdown),
        ]);
    }

    #[Route('/iframe/events-{_locale}.html', name: 'iframe_events')]
    public function iframeEvents(): Response
    {
        return $this->render('embed/iframe/events.html.twig', []);
    }

    #[Route('/static/events/{id}-{_locale}.html', name: 'static_event')]
    public function staticEvent(Request $request, EntityManagerInterface $em): Response
    {
        $event = $em->getRepository(Event::class)->find($request->attributes->get('id'));

        if(!$event || !$event->getIsPublic()) {
            throw $this->createNotFoundException();
        }

        return $this->render('embed/static/event.html.twig', [
            'event' => $event,
        ]);
    }

    #[Route('/static/events/{id}-{_locale}/meta.html', name: 'static_event_meta')]
    public function staticEventMeta(Request $request, EntityManagerInterface $em): Response
    {
        $event = $em->getRepository(Event::class)->find($request->attributes->get('id'));

        if(!$event || !$event->getIsPublic()) {
            throw $this->createNotFoundException();
        }

        return $this->render('embed/static/event-meta.html.twig', [
            'event' => $event,
        ]);
    }

    #[Route('/event-collection/documentation.html', name: 'event_collection_documentation')]
    public function eventCollectionDocumentation(string $host, string $instanceId): Response
    {
        $converter = new GithubFlavoredMarkdownConverter([
            'html_input' => 'strip',
            'allow_unsafe_links' => true,
        ]);
        $markdown = file_get_contents(__DIR__.'/../../documentation/event-collection-embed.md');
        $markdown = str_replace('%HOST%', $host, $markdown);
        $markdown = str_replace('%INSTANCE_ID%', $instanceId, $markdown);

        return $this->render('embed/documentation.html.twig', [
            'title' => $instanceId.'Event Collection Documentation',
            'documentation' => $converter->convert($markdown),
        ]);
    }

    #[Route('/iframe/event-collection/{collectionId}-{_locale}.html', name: 'iframe_event_collection')]
    public function iframeEventCollection(): Response
    {
        return $this->render('embed/iframe/event-collection.html.twig', []);
    }

    #[Route('/educations/documentation.html', name: 'educations_documentation')]
    public function educationsDocumentation(string $host, string $instanceId): Response
    {
        $converter = new GithubFlavoredMarkdownConverter([
            'html_input' => 'strip',
            'allow_unsafe_links' => true,
        ]);
        $markdown = file_get_contents(__DIR__.'/../../documentation/educations-embed.md');
        $markdown = str_replace('%HOST%', $host, $markdown);
        $markdown = str_replace('%INSTANCE_ID%', $instanceId, $markdown);

        return $this->render('embed/documentation.html.twig', [
            'title' => $instanceId.'Educations Documentation',
            'documentation' => $converter->convert($markdown),
        ]);
    }

    #[Route('/iframe/educations-{_locale}.html', name: 'iframe_educations')]
    public function iframeEducations(): Response
    {
        return $this->render('embed/iframe/educations.html.twig', []);
    }

    #[Route('/static/educations/{id}-{_locale}.html', name: 'static_education')]
    public function staticEducations(Request $request, EntityManagerInterface $em): Response
    {
        $education = $em->getRepository(Education::class)->find($request->attributes->get('id'));

        if(!$education || !$education->getIsPublic()) {
            throw $this->createNotFoundException();
        }

        return $this->render('embed/static/education.html.twig', [
            'education' => $education,
        ]);
    }

    #[Route('/static/educations/{id}-{_locale}/meta.html', name: 'static_education_meta')]
    public function staticEducationMeta(Request $request, EntityManagerInterface $em): Response
    {
        $education = $em->getRepository(Education::class)->find($request->attributes->get('id'));

        if(!$education || !$education->getIsPublic()) {
            throw $this->createNotFoundException();
        }

        return $this->render('embed/static/education-meta.html.twig', [
            'education' => $education,
        ]);
    }

    #[Route('/jobs/documentation.html', name: 'jobs_documentation')]
    public function jobsDocumentation(string $host, string $instanceId): Response
    {
        $converter = new GithubFlavoredMarkdownConverter([
            'html_input' => 'strip',
            'allow_unsafe_links' => true,
        ]);
        $markdown = file_get_contents(__DIR__.'/../../documentation/jobs-embed.md');
        $markdown = str_replace('%HOST%', $host, $markdown);
        $markdown = str_replace('%INSTANCE_ID%', $instanceId, $markdown);

        return $this->render('embed/documentation.html.twig', [
            'title' => $instanceId.'Jobs Documentation',
            'documentation' => $converter->convert($markdown),
        ]);
    }

    #[Route('/iframe/jobs-{_locale}.html', name: 'iframe_jobs')]
    public function iframeJobs(): Response
    {
        return $this->render('embed/iframe/jobs.html.twig', []);
    }

    #[Route('/static/jobs/{id}-{_locale}.html', name: 'static_job')]
    public function staticJobs(Request $request, EntityManagerInterface $em): Response
    {
        $job = $em->getRepository(Job::class)->find($request->attributes->get('id'));

        if(!$job || !$job->getIsPublic()) {
            throw $this->createNotFoundException();
        }

        return $this->render('embed/static/job.html.twig', [
            'job' => $job,
        ]);
    }

    #[Route('/static/jobs/{id}-{_locale}/meta.html', name: 'static_job_meta')]
    public function staticJobMeta(Request $request, EntityManagerInterface $em): Response
    {
        $job = $em->getRepository(Job::class)->find($request->attributes->get('id'));

        if(!$job || !$job->getIsPublic()) {
            throw $this->createNotFoundException();
        }

        return $this->render('embed/static/job-meta.html.twig', [
            'job' => $job,
        ]);
    }

    #[Route('/regions/documentation.html', name: 'regions_documentation')]
    public function regionsDocumentation(string $host, string $instanceId): Response
    {
        $converter = new GithubFlavoredMarkdownConverter([
            'html_input' => 'strip',
            'allow_unsafe_links' => true,
        ]);
        $markdown = file_get_contents(__DIR__.'/../../documentation/regions-embed.md');
        $markdown = str_replace('%HOST%', $host, $markdown);
        $markdown = str_replace('%INSTANCE_ID%', $instanceId, $markdown);

        return $this->render('embed/documentation.html.twig', [
            'title' => $instanceId.'Regions Documentation',
            'documentation' => $converter->convert($markdown),
        ]);
    }

    #[Route('/iframe/regions-wirkungsmessung-{_locale}.html', name: 'iframe_regions_wirkungsmessung')]
    public function iframeRegionsWirkungsmessung(): Response
    {
        return $this->render('embed/iframe/regions-wirkungsmessung.html.twig', []);
    }

    #[Route('/iframe/regions-{_locale}.html', name: 'iframe_regions')]
    public function iframeRegions(): Response
    {
        return $this->render('embed/iframe/regions.html.twig', []);
    }

    #[Route('/posts/documentation.html', name: 'posts_documentation')]
    public function postsDocumentation(string $host, string $instanceId): Response
    {
        $converter = new GithubFlavoredMarkdownConverter([
            'html_input' => 'strip',
            'allow_unsafe_links' => true,
        ]);
        $markdown = file_get_contents(__DIR__.'/../../documentation/posts-embed.md');
        $markdown = str_replace('%HOST%', $host, $markdown);
        $markdown = str_replace('%INSTANCE_ID%', $instanceId, $markdown);

        return $this->render('embed/documentation.html.twig', [
            'title' => $instanceId.'Posts Documentation',
            'documentation' => $converter->convert($markdown),
        ]);
    }

    #[Route('/iframe/posts-{_locale}.html', name: 'iframe_posts')]
    public function iframePosts(): Response
    {
        return $this->render('embed/iframe/posts.html.twig', []);
    }

    #[Route('/contacts/documentation.html', name: 'contacts_documentation')]
    public function contactsDocumentation(string $host, string $instanceId): Response
    {
        $converter = new GithubFlavoredMarkdownConverter([
            'html_input' => 'strip',
            'allow_unsafe_links' => true,
        ]);
        $markdown = file_get_contents(__DIR__.'/../../documentation/contacts-embed.md');
        $markdown = str_replace('%HOST%', $host, $markdown);
        $markdown = str_replace('%INSTANCE_ID%', $instanceId, $markdown);

        return $this->render('embed/documentation.html.twig', [
            'title' => $instanceId.'Contacts Documentation',
            'documentation' => $converter->convert($markdown),
        ]);
    }

    #[Route('/iframe/contacts-{_locale}.html', name: 'iframe_contacts')]
    public function iframeContacts(): Response
    {
        return $this->render('embed/iframe/contacts.html.twig', []);
    }

    #[Route('/circular-economy-projects/documentation.html', name: 'circular_economy_projects_documentation')]
    public function circularEconomyProjectsDocumentation(string $host, string $instanceId): Response
    {
        $converter = new GithubFlavoredMarkdownConverter([
            'html_input' => 'strip',
            'allow_unsafe_links' => true,
        ]);
        $markdown = file_get_contents(__DIR__.'/../../documentation/circular-economy-projects-embed.md');
        $markdown = str_replace('%HOST%', $host, $markdown);
        $markdown = str_replace('%INSTANCE_ID%', $instanceId, $markdown);

        return $this->render('embed/documentation.html.twig', [
            'title' => $instanceId.'CircularEconomyProjects Documentation',
            'documentation' => $converter->convert($markdown),
        ]);
    }

    #[Route('/iframe/circular-economy-projects-{_locale}.html', name: 'iframe_circular_economy_projects')]
    public function iframeCircularEconomyProjects(): Response
    {
        return $this->render('embed/iframe/circular-economy-projects.html.twig', []);
    }

    #[Route('/publications/documentation.html', name: 'publications_documentation')]
    public function publicationsDocumentation(string $host, string $instanceId): Response
    {
        $converter = new GithubFlavoredMarkdownConverter([
            'html_input' => 'strip',
            'allow_unsafe_links' => true,
        ]);
        $markdown = file_get_contents(__DIR__.'/../../documentation/publications-embed.md');
        $markdown = str_replace('%HOST%', $host, $markdown);
        $markdown = str_replace('%INSTANCE_ID%', $instanceId, $markdown);

        return $this->render('embed/documentation.html.twig', [
            'title' => $instanceId.'Publications Documentation',
            'documentation' => $converter->convert($markdown),
        ]);
    }

    #[Route('/iframe/publications-{_locale}.html', name: 'iframe_publications')]
    public function iframePublications(): Response
    {
        return $this->render('embed/iframe/publications.html.twig', []);
    }

    #[Route('/financial-supports/documentation.html', name: 'financial-supports_documentation')]
    public function financialSupportsDocumentation(string $host, string $instanceId): Response
    {
        $converter = new GithubFlavoredMarkdownConverter([
            'html_input' => 'strip',
            'allow_unsafe_links' => true,
        ]);
        $markdown = file_get_contents(__DIR__.'/../../documentation/financial-supports-embed.md');
        $markdown = str_replace('%HOST%', $host, $markdown);
        $markdown = str_replace('%INSTANCE_ID%', $instanceId, $markdown);

        return $this->render('embed/documentation.html.twig', [
            'title' => $instanceId.'FinancialSupports Documentation',
            'documentation' => $converter->convert($markdown),
        ]);
    }

    #[Route('/iframe/financial-supports-{_locale}.html', name: 'iframe_financial-supports')]
    public function iframeFinancialSupports(): Response
    {
        return $this->render('embed/iframe/financial-supports.html.twig', []);
    }

    #[Route('/static/financial-supports/{id}-{_locale}.html', name: 'static_financial-support')]
    public function staticFinancialSupports(Request $request, EntityManagerInterface $em): Response
    {
        $financialSupport = $em->getRepository(FinancialSupport::class)->find($request->attributes->get('id'));

        if(!$financialSupport || !$financialSupport->getIsPublic()) {
            throw $this->createNotFoundException();
        }

        return $this->render('embed/static/financial-support.html.twig', [
            'financialSupport' => $financialSupport,
        ]);
    }

    #[Route('/static/financial-supports/{id}-{_locale}/meta.html', name: 'static_financial-support_meta')]
    public function staticFinancialSupportMeta(Request $request, EntityManagerInterface $em): Response
    {
        $financialSupport = $em->getRepository(FinancialSupport::class)->find($request->attributes->get('id'));

        if(!$financialSupport || !$financialSupport->getIsPublic()) {
            throw $this->createNotFoundException();
        }

        return $this->render('embed/static/financial-support-meta.html.twig', [
            'financialSupport' => $financialSupport,
        ]);
    }

    #[Route('/financial-support-collection/documentation.html', name: 'financial_support_collection_documentation')]
    public function financialSupportCollectionDocumentation(string $host, string $instanceId): Response
    {
        $converter = new GithubFlavoredMarkdownConverter([
            'html_input' => 'strip',
            'allow_unsafe_links' => true,
        ]);
        $markdown = file_get_contents(__DIR__.'/../../documentation/financial-support-collection-embed.md');
        $markdown = str_replace('%HOST%', $host, $markdown);
        $markdown = str_replace('%INSTANCE_ID%', $instanceId, $markdown);

        return $this->render('embed/documentation.html.twig', [
            'title' => $instanceId.'Financial Support Collection Documentation',
            'documentation' => $converter->convert($markdown),
        ]);
    }

    #[Route('/iframe/financial-support-collection/{collectionId}-{_locale}.html', name: 'iframe_financial_support_collection', requirements: ['collectionId' => '\d+'])]
    public function iframeFinancialSupportCollection(): Response
    {
        return $this->render('embed/iframe/financial-support-collection.html.twig', []);
    }

    #[Route('/feedback/documentation.html', name: 'feedback_documentation')]
    public function feedbackDocumentation(string $host, string $instanceId): Response
    {
        $converter = new GithubFlavoredMarkdownConverter([
            'html_input' => 'strip',
            'allow_unsafe_links' => true,
        ]);
        $markdown = file_get_contents(__DIR__.'/../../documentation/feedback-embed.md');
        $markdown = str_replace('%HOST%', $host, $markdown);
        $markdown = str_replace('%INSTANCE_ID%', $instanceId, $markdown);

        return $this->render('embed/documentation.html.twig', [
            'title' => $instanceId.'Feedback Documentation',
            'documentation' => $converter->convert($markdown),
        ]);
    }

    #[Route('/iframe/feedback-{_locale}.html', name: 'iframe_feedback')]
    public function iframeFeedback(): Response
    {
        return $this->render('embed/iframe/feedback.html.twig', []);
    }

}
